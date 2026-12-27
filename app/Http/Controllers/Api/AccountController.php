<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SkybarReservation;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function bookings(Request $request): JsonResponse
    {
        $user = $request->user();
        $payments = collect();
        if (config('services.bakong.enabled')) {
            $payments = BookingPayment::query()->where('customer_id', $user->id)->latest('id')->get()
                ->unique(fn (BookingPayment $payment): string => $payment->service_type.':'.$payment->booking_id)
                ->keyBy(fn (BookingPayment $payment): string => $payment->service_type.':'.$payment->booking_id);
        }
        $bookings = Booking::query()
            ->with('roomType:id,name')
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn (Booking $booking): array => [
                'id' => $booking->id,
                'serviceType' => 'rooms',
                'serviceName' => $booking->roomType?->name ?? 'Room booking',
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
                'canCancel' => (int) $booking->user_id === (int) $user->id
                    && in_array($booking->status, ['pending', 'approved', 'confirmed'], true)
                    && now()->lessThan($booking->check_in->copy()->startOfDay()),
                'total' => (float) $booking->total,
                'payment' => $this->paymentSummary($payments->get('rooms:'.$booking->id)),
                'paymentRequired' => (bool) config('services.bakong.enabled'),
                'createdAt' => $booking->created_at?->toIso8601String(),
            ]);
        foreach ([
            'restaurant' => RestaurantReservation::class,
            'hall' => HallRequest::class,
            'skybar' => SkybarReservation::class,
        ] as $service => $model) {
            $dateColumn = $service === 'hall' ? 'event_date' : 'reservation_date';
            $model::query()->where('user_id', $user->id)->latest()->get()->each(function ($booking) use (&$bookings, $service, $dateColumn, $payments): void {
                $startDate = $booking->{$dateColumn}?->format('Y-m-d');
                $bookings->push([
                    'id' => $booking->id,
                    'serviceType' => $service,
                    'serviceName' => match ($service) {
                        'restaurant' => 'Restaurant reservation',
                        'hall' => $booking->venue_name,
                        default => $booking->area_name,
                    },
                    'reference' => $booking->reference,
                    'guestName' => $booking->guest_name,
                    'email' => $booking->email,
                    'phone' => $booking->phone,
                    'startDate' => $startDate,
                    'startTime' => $service === 'hall' ? $booking->start_time : $booking->reservation_time,
                    'checkIn' => $startDate,
                    'checkOut' => null,
                    'adults' => $booking->guests,
                    'children' => 0,
                    'status' => $booking->status,
                    'canCancel' => in_array($booking->status, ['pending', 'approved'], true)
                        && now()->lessThan(Carbon::parse($startDate.' '.($service === 'hall' ? $booking->start_time : $booking->reservation_time))),
                    'total' => $service === 'hall' ? (float) $booking->estimate_total : (float) ($booking->minimum_spend ?? 0),
                    'payment' => $this->paymentSummary($payments->get($service.':'.$booking->id)),
                    'paymentRequired' => (bool) config('services.bakong.enabled'),
                    'createdAt' => $booking->created_at?->toIso8601String(),
                ]);
            });
        }
        $bookings = $bookings->sortByDesc('createdAt')->values();

        return response()->json(['data' => $bookings]);
    }

    private function paymentSummary(?BookingPayment $payment): ?array
    {
        if (! $payment) {
            return null;
        }

        return [
            'id' => $payment->id,
            'reference' => $payment->payment_reference,
            'status' => $payment->status,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'transactionReference' => $payment->transaction_reference,
        ];
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => preg_replace('/[\s()\-]/', '', trim($request->input('phone')))]);
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id), Rule::unique('admins', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^(?=(?:\D*\d){8,15}\D*$)\+?[0-9\s()\-]+$/', Rule::unique('users', 'phone')->ignore($user->id)],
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

        $emailChanged = mb_strtolower($user->email) !== mb_strtolower($data['email']);
        $phoneChanged = array_key_exists('phone', $data) && $user->phone !== (preg_replace('/[\s()\-]/', '', trim((string) $data['phone'])) ?: null);
        $user->name = $data['name'];
        $user->email = mb_strtolower($data['email']);
        if (array_key_exists('phone', $data)) {
            $user->phone = preg_replace('/[\s()\-]/', '', trim((string) $data['phone'])) ?: null;
        }
        if ($phoneChanged) {
            $user->phone_verified_at = null;
        }
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        DB::transaction(function () use ($user): void {
            $user->save();
            ActivityLogger::record($user, 'customer.profile.updated', 'Customer profile updated.', 'user', $user->id);
        });
        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'emailVerified' => $user->hasVerifiedEmail(),
                'phoneVerified' => $user->phone_verified_at !== null,
                'isAdmin' => (bool) $user->is_admin,
            ],
        ]);
    }
}
