<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function bookings(Request $request): JsonResponse
    {
        $user = $request->user();
        $bookings = Booking::query()
            ->with('roomType:id,name')
            ->where(fn ($query) => $query
                ->where('user_id', $user->id)
                ->orWhere('email', $user->email))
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

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! empty($data['password'])) {
            if (empty($data['current_password']) || ! Hash::check($data['current_password'], $user->password)) {
                return response()->json([
                    'message' => 'The current password is not correct.',
                    'errors' => ['current_password' => ['The current password is not correct.']],
                ], 422);
            }
            $user->password = $data['password'];
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        DB::transaction(function () use ($user): void {
            $user->save();
            ActivityLogger::record($user, 'customer.profile.updated', 'Customer profile updated.', 'user', $user->id);
        });

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isAdmin' => (bool) $user->is_admin,
            ],
        ]);
    }
}
