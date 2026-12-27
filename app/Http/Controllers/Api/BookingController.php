<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\Booking;
use App\Models\RoomType;
use App\Support\ActivityLogger;
use App\Support\BookingAssignment;
use App\Support\BookingNotifier;
use App\Support\BookingWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function cancel(Request $request, string $reference): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:2000']]);
        $booking = BookingWorkflow::cancelForCustomer('rooms', $reference, $request->user(), $data['reason'] ?? null);

        return response()->json(['data' => ['reference' => $booking->reference, 'status' => $booking->status]]);
    }

    public function store(GuestContactRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), $request->validate([
            'roomId' => ['required', 'integer', 'exists:room_types,id'],
            'checkIn' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'checkOut' => ['required', 'date_format:Y-m-d', 'after:checkIn'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['required', 'integer', 'min:0', 'max:20'],
        ]));

        $booking = DB::transaction(function () use ($data, $request): Booking {
            $roomType = RoomType::query()->lockForUpdate()->findOrFail($data['roomId']);
            if ($data['adults'] > $roomType->max_adults || $data['children'] > $roomType->max_children) {
                throw ValidationException::withMessages([
                    'adults' => ['The guest count exceeds this room type capacity.'],
                ]);
            }

            $capacity = $roomType->rooms()->count();
            $reserved = $roomType->bookings()
                ->whereIn('status', ['pending', 'approved', 'confirmed'])
                ->whereDate('check_in', '<', $data['checkOut'])
                ->whereDate('check_out', '>', $data['checkIn'])
                ->count();

            if ($capacity < 1 || $reserved >= $capacity) {
                throw ValidationException::withMessages([
                    'roomId' => ['This room type is not available for those dates.'],
                ]);
            }

            $nights = (int) now()->parse($data['checkIn'])->diffInDays(now()->parse($data['checkOut']));
            $user = $request->user();
            $ownerId = BookingAssignment::nextOwnerId('rooms');

            $booking = Booking::create([
                'user_id' => $user?->id,
                'property_owner_id' => $ownerId,
                'room_type_id' => $roomType->id,
                'reference' => 'SE-'.Str::upper(Str::random(10)),
                'guest_name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?: $data['phone'],
                'check_in' => $data['checkIn'],
                'check_out' => $data['checkOut'],
                'adults' => $data['adults'],
                'children' => $data['children'],
                'status' => 'pending',
                'total' => $roomType->price * $nights,
            ]);

            ActivityLogger::record($user, 'booking.room.created', 'Room reservation submitted.', 'booking', $booking->id);
            BookingWorkflow::recordCreated('rooms', $booking, $ownerId, $user?->id);

            return $booking;
        });

        BookingNotifier::bookingRequested($booking, 'rooms');

        return response()->json([
            'data' => [
                'reference' => $booking->reference,
                'status' => $booking->status,
                'roomId' => $booking->room_type_id,
                'roomName' => RoomType::find($booking->room_type_id)?->name,
                'guestName' => $booking->guest_name,
                'email' => $booking->email,
                'phone' => $booking->phone,
                'checkIn' => $booking->check_in->format('Y-m-d'),
                'checkOut' => $booking->check_out->format('Y-m-d'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'nights' => $booking->check_in->diffInDays($booking->check_out),
                'total' => (float) $booking->total,
            ],
        ], 201);
    }
}
