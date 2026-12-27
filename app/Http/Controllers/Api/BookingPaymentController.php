<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\HallRequest;
use App\Models\RestaurantReservation;
use App\Models\SiteSetting;
use App\Models\SkybarReservation;
use App\Support\BakongPaymentService;
use App\Support\BookingNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class BookingPaymentController extends Controller
{
    private const MODELS = [
        'rooms' => Booking::class,
        'hall' => HallRequest::class,
        'restaurant' => RestaurantReservation::class,
        'skybar' => SkybarReservation::class,
    ];

    public function store(Request $request, BakongPaymentService $bakong): JsonResponse
    {
        $data = $request->validate([
            'service' => ['required', Rule::in(array_keys(self::MODELS))],
            'reference' => ['required', 'string', 'max:255'],
            'currency' => ['required', Rule::in(['USD', 'KHR'])],
        ]);

        $model = self::MODELS[$data['service']];
        $booking = $model::query()
            ->where('reference', $data['reference'])
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if (! config('services.bakong.enabled')) {
            return response()->json(['data' => [
                'mode' => 'booking_only',
                'paymentRequired' => false,
                'bookingReference' => $booking->reference,
                'service' => $data['service'],
                'guestName' => $booking->guest_name,
                'bookingStatus' => $booking->status,
                'hotelName' => SiteSetting::query()->value('hotel_name') ?: config('app.name'),
            ]]);
        }

        if (! $bakong->isConfigured($data['currency'])) {
            return response()->json([
                'message' => 'KHQR checkout is not configured yet. Contact the hotel to arrange payment.',
                'code' => 'khqr_not_configured',
            ], 503);
        }

        $payment = DB::transaction(function () use ($bakong, $booking, $data, $request): BookingPayment {
            $bookingModel = self::MODELS[$data['service']];
            $booking = $bookingModel::query()->lockForUpdate()->findOrFail($booking->getKey());
            if (in_array($booking->status, ['declined', 'cancelled'], true)) {
                throw ValidationException::withMessages(['booking' => ['This booking is not eligible for payment.']]);
            }
            if ($data['service'] === 'hall' && $booking->request_type !== 'booking') {
                throw ValidationException::withMessages(['booking' => ['Hall quote requests are not eligible for payment.']]);
            }

            $settled = BookingPayment::query()
                ->where('service_type', $data['service'])
                ->where('booking_id', $booking->getKey())
                ->whereIn('status', ['paid', 'verification_required'])
                ->lockForUpdate()
                ->exists();
            if ($settled) {
                throw ValidationException::withMessages(['payment' => ['This booking already has a paid or unresolved payment.']]);
            }

            $existing = BookingPayment::query()
                ->where('service_type', $data['service'])
                ->where('booking_id', $booking->getKey())
                ->whereIn('status', ['pending', 'processing'])
                ->where('expires_at', '>', now())
                ->latest('id')
                ->lockForUpdate()
                ->first();
            if ($existing) {
                if ($existing->currency !== $data['currency']) {
                    throw ValidationException::withMessages(['currency' => ['An active payment is already open in '.$existing->currency.'. Finish it or wait for it to expire before choosing another currency.']]);
                }

                return $existing;
            }

            $reference = 'PAY-'.Str::upper(Str::random(20));
            $expirationMinutes = max(1, min(10, (int) config('services.bakong.qr_expiration_minutes', 10)));

            return BookingPayment::query()->create([
                'service_type' => $data['service'],
                'booking_id' => $booking->getKey(),
                'customer_id' => $request->user()->id,
                'booking_reference' => $booking->reference,
                'payment_reference' => $reference,
                'merchant_reference' => $reference,
                'payment_method' => 'khqr',
                'amount' => $bakong->amountFor($data['service'], $booking, $data['currency']),
                'currency' => $data['currency'],
                'status' => 'pending',
                'verification_status' => 'unverified',
                'expires_at' => now()->addMinutes($expirationMinutes),
            ]);
        });

        return response()->json(['data' => $this->present($payment, $bakong)], 201);
    }

    public function show(Request $request, BookingPayment $payment, BakongPaymentService $bakong): JsonResponse
    {
        abort_unless((int) $payment->customer_id === (int) $request->user()->id, 404);

        return response()->json(['data' => $this->present($payment, $bakong)]);
    }

    public function verify(Request $request, BookingPayment $payment, BakongPaymentService $bakong): JsonResponse
    {
        abort_unless((int) $payment->customer_id === (int) $request->user()->id, 404);
        if ($payment->status === 'paid') {
            return response()->json(['data' => $this->present($payment, $bakong)]);
        }
        if (! $bakong->isConfigured($payment->currency)) {
            return response()->json(['message' => 'KHQR verification is not configured.', 'code' => 'khqr_not_configured'], 503);
        }

        $data = $request->validate(['qr' => ['required', 'string', 'min:50', 'max:1024']]);
        $fields = $this->parseKhqr($data['qr']);
        $this->assertQrMatchesPayment($fields, $payment, $bakong);
        $md5 = md5($data['qr']);

        if ($payment->qr_md5 !== null && ! hash_equals($payment->qr_md5, $md5)) {
            throw ValidationException::withMessages(['qr' => ['This payment reference is already tied to a different QR code.']]);
        }
        $payment->forceFill(['qr_md5' => $md5, 'verification_status' => 'checking'])->save();

        try {
            $result = $bakong->verifyTransaction($payment, $md5);
        } catch (Throwable $exception) {
            report($exception);
            $payment->forceFill(['verification_status' => 'unavailable'])->save();

            return response()->json(['data' => $this->present($payment->fresh(), $bakong), 'message' => 'Payment verification is temporarily unavailable.'], 503);
        }

        if (! $result['found']) {
            $expired = $payment->expires_at !== null && $payment->expires_at->isPast();
            $payment->forceFill([
                'status' => $expired ? 'expired' : 'pending',
                'verification_status' => $expired ? 'expired' : 'not_found',
            ])->save();

            return response()->json(['data' => $this->present($payment->fresh(), $bakong)]);
        }

        $transaction = $result['transaction'];
        $updated = DB::transaction(function () use ($payment, $transaction): BookingPayment {
            $locked = BookingPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status === 'paid') {
                return $locked;
            }
            $bookingModel = self::MODELS[$locked->service_type];
            $booking = $bookingModel::query()->lockForUpdate()->findOrFail($locked->booking_id);
            if (in_array($booking->status, ['declined', 'cancelled'], true)) {
                $locked->forceFill(['status' => 'verification_required', 'verification_status' => 'booking_ineligible'])->save();

                return $locked;
            }
            if (! empty($transaction['createdDateMs'])
                && $locked->expires_at
                && (int) $transaction['createdDateMs'] > $locked->expires_at->getTimestampMs()) {
                $locked->forceFill(['status' => 'verification_required', 'verification_status' => 'late_transaction'])->save();

                return $locked;
            }
            if (BookingPayment::query()->where('transaction_reference', $transaction['hash'])->where('id', '<>', $locked->id)->exists()) {
                $locked->forceFill(['status' => 'verification_required', 'verification_status' => 'duplicate_transaction'])->save();

                return $locked;
            }

            $locked->forceFill([
                'transaction_reference' => $transaction['hash'],
                'status' => 'paid',
                'verification_status' => 'verified',
                'verification_details' => [
                    'toAccountId' => $transaction['toAccountId'],
                    'amount' => $transaction['amount'],
                    'currency' => $transaction['currency'],
                    'createdDateMs' => $transaction['createdDateMs'] ?? null,
                ],
                'paid_at' => now(),
            ])->save();

            return $locked;
        });

        if ($updated->status === 'paid' && $payment->status !== 'paid') {
            $booking = (self::MODELS[$updated->service_type])::query()->find($updated->booking_id);
            if ($booking) {
                BookingNotifier::paymentSucceeded($booking, $updated->service_type, $updated);
            }
        }

        return response()->json(['data' => $this->present($updated, $bakong)]);
    }

    /** @return array<string, mixed> */
    private function present(BookingPayment $payment, BakongPaymentService $bakong): array
    {
        $booking = (self::MODELS[$payment->service_type])::query()->find($payment->booking_id);
        $bookingDetails = match ($payment->service_type) {
            'rooms' => $booking ? [
                'room' => $booking->roomType?->name,
                'checkIn' => $booking->check_in?->format('Y-m-d'),
                'checkOut' => $booking->check_out?->format('Y-m-d'),
                'adults' => $booking->adults,
                'children' => $booking->children,
            ] : [],
            'hall' => $booking ? [
                'venue' => $booking->venue_name,
                'eventDate' => $booking->event_date?->format('Y-m-d'),
                'startTime' => $booking->start_time,
                'guests' => $booking->guests,
            ] : [],
            'restaurant' => $booking ? [
                'date' => $booking->reservation_date?->format('Y-m-d'),
                'time' => $booking->reservation_time,
                'guests' => $booking->guests,
            ] : [],
            'skybar' => $booking ? [
                'area' => $booking->area_name,
                'date' => $booking->reservation_date?->format('Y-m-d'),
                'time' => $booking->reservation_time,
                'guests' => $booking->guests,
            ] : [],
        };

        return [
            'id' => $payment->id,
            'reference' => $payment->payment_reference,
            'bookingReference' => $payment->booking_reference,
            'service' => $payment->service_type,
            'guestName' => $booking?->guest_name,
            'amount' => (float) $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status,
            'verificationStatus' => $payment->verification_status,
            'expiresAt' => $payment->expires_at?->toIso8601String(),
            'merchant' => $bakong->merchantConfiguration(),
            'currencyCode' => $payment->currency === 'USD' ? 840 : 116,
            'qrExpirationTimestamp' => $payment->expires_at?->getTimestampMs(),
            'transactionReference' => $payment->transaction_reference,
            'paidAt' => $payment->paid_at?->toIso8601String(),
            'bookingStatus' => $booking?->status,
            'bookingDetails' => array_filter($bookingDetails, static fn (mixed $value): bool => $value !== null && $value !== ''),
            'hotelName' => SiteSetting::query()->value('hotel_name') ?: config('app.name'),
        ];
    }

    /** @return array<string, mixed> */
    private function parseKhqr(string $qr): array
    {
        if (! preg_match('/^([\s\S]*63)04([0-9A-Fa-f]{4})$/', $qr, $matches)) {
            throw ValidationException::withMessages(['qr' => ['The KHQR payload is invalid.']]);
        }
        if (strtoupper($matches[2]) !== $this->crc16($matches[1].'04')) {
            throw ValidationException::withMessages(['qr' => ['The KHQR checksum is invalid.']]);
        }

        $fields = $this->parseTlv($qr);
        $merchantTag = $fields['30'] ?? $fields['29'] ?? null;
        if (! is_string($merchantTag) || ! is_string($fields['62'] ?? null)) {
            throw ValidationException::withMessages(['qr' => ['The KHQR merchant or reference data is missing.']]);
        }

        $fields['merchantAccount'] = $this->parseTlv($merchantTag);
        $fields['additionalData'] = $this->parseTlv($fields['62']);

        return $fields;
    }

    /** @return array<string, string> */
    private function parseTlv(string $payload): array
    {
        $fields = [];
        $offset = 0;
        $length = strlen($payload);
        while ($offset < $length) {
            if ($offset + 4 > $length) {
                throw ValidationException::withMessages(['qr' => ['The KHQR data is malformed.']]);
            }
            $tag = substr($payload, $offset, 2);
            $size = substr($payload, $offset + 2, 2);
            if (! ctype_digit($tag) || ! ctype_digit($size)) {
                throw ValidationException::withMessages(['qr' => ['The KHQR data is malformed.']]);
            }
            $valueLength = (int) $size;
            $value = substr($payload, $offset + 4, $valueLength);
            if (strlen($value) !== $valueLength || array_key_exists($tag, $fields)) {
                throw ValidationException::withMessages(['qr' => ['The KHQR data is malformed.']]);
            }
            $fields[$tag] = $value;
            $offset += 4 + $valueLength;
        }

        return $fields;
    }

    private function assertQrMatchesPayment(array $fields, BookingPayment $payment, BakongPaymentService $bakong): void
    {
        $merchant = $bakong->merchantConfiguration();
        $expectedCurrency = $payment->currency === 'USD' ? '840' : '116';
        if (($fields['01'] ?? null) !== '12'
            || ($fields['53'] ?? null) !== $expectedCurrency
            || abs((float) ($fields['54'] ?? 0) - (float) $payment->amount) > 0.00001
            || ($fields['59'] ?? null) !== $merchant['merchantName']
            || ($fields['60'] ?? null) !== $merchant['merchantCity']
            || ($fields['52'] ?? null) !== $merchant['merchantCategoryCode']
            || ($fields['merchantAccount']['00'] ?? null) !== $merchant['accountId']
            || ($fields['merchantAccount']['01'] ?? null) !== $merchant['merchantId']
            || ($fields['merchantAccount']['02'] ?? null) !== $merchant['acquiringBank']
            || ($fields['additionalData']['01'] ?? null) !== $payment->merchant_reference) {
            throw ValidationException::withMessages(['qr' => ['The KHQR code does not match this booking payment.']]);
        }
    }

    private function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        foreach (str_split($payload) as $character) {
            $crc ^= ord($character) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
