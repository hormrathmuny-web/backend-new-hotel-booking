<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Support\BakongPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function configuration(BakongPaymentService $bakong): JsonResponse
    {
        $values = [
            'BAKONG_API_TOKEN' => config('services.bakong.api_token'),
            'BAKONG_ACCOUNT_ID' => config('services.bakong.account_id'),
            'BAKONG_MERCHANT_NAME' => config('services.bakong.merchant_name'),
            'BAKONG_MERCHANT_CITY' => config('services.bakong.merchant_city'),
            'BAKONG_MERCHANT_ID' => config('services.bakong.merchant_id'),
            'BAKONG_ACQUIRING_BANK' => config('services.bakong.acquiring_bank'),
            'BAKONG_MERCHANT_CATEGORY_CODE' => config('services.bakong.merchant_category_code'),
        ];

        return response()->json(['data' => [
            'enabled' => (bool) config('services.bakong.enabled'),
            'usdReady' => (bool) config('services.bakong.enabled') && $bakong->isConfigured('USD'),
            'khrReady' => (bool) config('services.bakong.enabled') && $bakong->isConfigured('KHR'),
            'missing' => collect($values)->filter(static fn (mixed $value): bool => blank($value))->keys()->values(),
            'khrRateConfigured' => (float) config('services.bakong.usd_to_khr_rate') > 0,
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        if (! config('services.bakong.enabled')) {
            return response()->json(['data' => []]);
        }

        $filters = $request->validate([
            'service' => ['nullable', Rule::in(['rooms', 'hall', 'restaurant', 'skybar'])],
            'status' => ['nullable', Rule::in(['pending', 'processing', 'paid', 'failed', 'expired', 'verification_required', 'refunded'])],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $payments = BookingPayment::query()->with('customer:id,name,email,phone')
            ->when($filters['service'] ?? null, fn ($query, string $service) => $query->where('service_type', $service))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($matches) use ($search): void {
                    $term = '%'.$search.'%';
                    $matches->where('booking_reference', 'like', $term)
                        ->orWhere('payment_reference', 'like', $term)
                        ->orWhere('transaction_reference', 'like', $term);
                });
            })
            ->latest('id')
            ->limit(250)
            ->get()
            ->map(fn (BookingPayment $payment): array => [
                'id' => $payment->id,
                'service' => $payment->service_type,
                'bookingReference' => $payment->booking_reference,
                'paymentReference' => $payment->payment_reference,
                'transactionReference' => $payment->transaction_reference,
                'customer' => $payment->customer?->name,
                'email' => $payment->customer?->email,
                'phone' => $payment->customer?->phone,
                'amount' => (float) $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'verificationStatus' => $payment->verification_status,
                'verificationDetails' => $payment->verification_details,
                'createdAt' => $payment->created_at?->toIso8601String(),
                'paidAt' => $payment->paid_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $payments]);
    }
}
