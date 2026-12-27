<?php

namespace App\Support;

use App\Models\BookingPayment;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class BakongPaymentService
{
    /** @return array<string, mixed> */
    public function merchantConfiguration(): array
    {
        return [
            'accountId' => config('services.bakong.account_id'),
            'merchantName' => config('services.bakong.merchant_name'),
            'merchantCity' => config('services.bakong.merchant_city'),
            'merchantId' => config('services.bakong.merchant_id'),
            'acquiringBank' => config('services.bakong.acquiring_bank'),
            'merchantCategoryCode' => config('services.bakong.merchant_category_code'),
        ];
    }

    public function isConfigured(string $currency): bool
    {
        $merchantConfigured = collect($this->merchantConfiguration())->every(
            static fn (mixed $value): bool => is_string($value) && trim($value) !== '',
        );

        return $merchantConfigured
            && filled(config('services.bakong.api_token'))
            && ($currency !== 'KHR' || (float) config('services.bakong.usd_to_khr_rate') > 0);
    }

    public function amountFor(string $service, mixed $booking, string $currency): string
    {
        $usdAmount = match ($service) {
            'rooms' => (float) $booking->total,
            'hall' => (float) $booking->estimate_deposit,
            'skybar' => (float) $booking->deposit,
            'restaurant' => (float) config('services.bakong.restaurant_deposit_per_guest_usd') * (int) $booking->guests,
            default => throw new RuntimeException('Unsupported booking service.'),
        };

        if ($usdAmount <= 0) {
            throw ValidationException::withMessages(['payment' => ['This booking does not have a payable amount configured.']]);
        }

        if ($currency === 'KHR') {
            $rate = (float) config('services.bakong.usd_to_khr_rate');
            if ($rate <= 0) {
                throw ValidationException::withMessages(['currency' => ['KHR payments are unavailable until the bank exchange rate is configured.']]);
            }

            return number_format(round($usdAmount * $rate), 0, '.', '');
        }

        return number_format($usdAmount, 2, '.', '');
    }

    /** @return array<string, mixed> */
    public function verifyTransaction(BookingPayment $payment, string $md5): array
    {
        $response = Http::acceptJson()
            ->asJson()
            ->withToken((string) config('services.bakong.api_token'))
            ->timeout(10)
            ->post(rtrim((string) config('services.bakong.api_url'), '/').'/v1/check_transaction_by_md5', ['md5' => $md5]);

        if (! $response->successful()) {
            throw new RuntimeException('Bakong payment verification is temporarily unavailable.');
        }

        $result = $response->json();
        if (! is_array($result) || (int) ($result['responseCode'] ?? -1) !== 0 || ! is_array($result['data'] ?? null)) {
            return ['found' => false, 'responseCode' => $result['responseCode'] ?? null];
        }

        $transaction = $result['data'];
        $expectedAccount = (string) config('services.bakong.account_id');
        $expectedCurrency = $payment->currency;
        $expectedAmount = (float) $payment->amount;
        $actualCurrency = strtoupper((string) ($transaction['currency'] ?? ''));
        $actualAmount = (float) ($transaction['amount'] ?? 0);

        if (($transaction['toAccountId'] ?? null) !== $expectedAccount
            || $actualCurrency !== $expectedCurrency
            || abs($actualAmount - $expectedAmount) > 0.00001
            || empty($transaction['hash'])) {
            throw new RuntimeException('Bakong returned transaction details that do not match this payment.');
        }

        return ['found' => true, 'transaction' => $transaction];
    }
}
