<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\ActivityLogger;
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
                'status' => $booking->status,
                'total' => (float) $booking->total,
                'createdAt' => $booking->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $bookings]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['pending', 'confirmed', 'cancelled', 'completed'])],
        ]);

        DB::transaction(function () use ($request, $booking, $data): void {
            $booking->update(['status' => $data['status']]);
            ActivityLogger::record($request->user(), 'booking.room.status_changed', 'Room reservation status changed to '.$data['status'].'.', 'booking', $booking->id);
        });

        return response()->json(['data' => ['id' => $booking->id, 'status' => $booking->status]]);
    }
}
