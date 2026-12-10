<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestContactRequest;
use App\Models\ApiToken;
use App\Models\Booking;
use App\Models\RoomType;
use App\Support\ActivityLogger;
use App\Support\GuestRequestConfirmation;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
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
                ->where('status', 'confirmed')
                ->whereDate('check_in', '<', $data['checkOut'])
                ->whereDate('check_out', '>', $data['checkIn'])
                ->count();

            if ($capacity < 1 || $reserved >= $capacity) {
                throw ValidationException::withMessages([
                    'roomId' => ['This room type is not available for those dates.'],
                ]);
            }

            $nights = (int) now()->parse($data['checkIn'])->diffInDays(now()->parse($data['checkOut']));
            $user = $request->bearerToken()
                ? ApiToken::findValid($request->bearerToken())?->user
                : null;

            $booking = Booking::create([
                'user_id' => $user?->id,
                'room_type_id' => $roomType->id,
                'reference' => 'SE-'.Str::upper(Str::random(10)),
                'guest_name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'check_in' => $data['checkIn'],
                'check_out' => $data['checkOut'],
                'adults' => $data['adults'],
                'children' => $data['children'],
                'status' => 'confirmed',
                'total' => $roomType->price * $nights,
            ]);

            ActivityLogger::record($user, 'booking.room.created', 'Room reservation submitted.', 'booking', $booking->id);

            return $booking;
        });

        GuestRequestConfirmation::send($booking->email, 'room booking', $booking->reference);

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
