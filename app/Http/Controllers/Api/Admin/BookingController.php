<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\ActivityLogger;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    public function index(): JsonResponse
    {
        $bookings = Booking::query()
            ->with('roomType:id,name')
            ->latest()
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'roomName' => $booking->roomType?->name,
                'guestName' => $booking->guest_name,
                'email' => $booking->email,
                'phone' => $booking->phone,
                'checkIn' => $booking->check_in->format('Y-m-d'),
                'checkOut' => $booking->check_out->format('Y-m-d'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'status' => $booking->status === 'confirmed' ? 'approved' : $booking->status,
                'total' => (float) $booking->total,
                'createdAt' => $booking->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $bookings]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'approved', 'declined', 'confirmed', 'cancelled', 'completed'])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $status = $data['status'] === 'confirmed' ? 'approved' : $data['status'];
        if (in_array($status, ['approved', 'declined'], true)) {
            $booking = BookingWorkflow::decide('rooms', $booking->id, $request->user(), $status, $data['reason'] ?? null);
            BookingNotifier::decision($booking, 'rooms', $status);
        } else {
            DB::transaction(function () use ($request, $booking, $status, $data): void {
                $previous = $booking->status;
                $changes = ['status' => $status];
                if ($status === 'cancelled') {
                    $changes += ['cancelled_by_admin_id' => $request->user()->id, 'cancelled_at' => now(), 'cancellation_reason' => $data['reason'] ?? null];
                }
                $booking->update($changes);
                BookingWorkflow::history('rooms', $booking, 'booking.'.$status, $previous, $status, null, $request->user()->id, 'admin', $data['reason'] ?? 'Booking status changed by administrator.');
                ActivityLogger::record($request->user(), 'booking.room.status_changed', 'Room reservation status changed to '.$status.'.', 'booking', $booking->id);
            });
            $booking = $booking->fresh();
            if ($status === 'cancelled') {
                BookingNotifier::cancelled($booking, 'rooms', 'an administrator');
            }
        }

        return response()->json(['data' => ['id' => $booking->id, 'status' => $booking->status]]);
    }
}
