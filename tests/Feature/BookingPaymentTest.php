<?php

use App\Models\BookingPayment;
use App\Models\RestaurantReservation;
use App\Models\User;
use App\Support\BakongPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('does not start KHQR checkout when merchant verification is not configured', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $token = apiTokenFor($user);

    $this->postJson('/api/payments', [
        'service' => 'rooms',
        'reference' => 'SE-MISSING',
        'currency' => 'USD',
    ], ['Authorization' => 'Bearer '.$token])
        ->assertServiceUnavailable()
        ->assertJsonPath('code', 'khqr_not_configured');
});

it('calculates restaurant and bank-converted KHR amounts on the server', function (): void {
    config([
        'services.bakong.restaurant_deposit_per_guest_usd' => 10,
        'services.bakong.usd_to_khr_rate' => 4100,
    ]);

    $service = new BakongPaymentService;
    $booking = (object) ['guests' => 3];

    expect($service->amountFor('restaurant', $booking, 'USD'))->toBe('30.00')
        ->and($service->amountFor('restaurant', $booking, 'KHR'))->toBe('123000');
});

it('uses each service booking table amount instead of a browser supplied amount', function (): void {
    config(['services.bakong.restaurant_deposit_per_guest_usd' => 10]);
    $service = new BakongPaymentService;

    expect($service->amountFor('rooms', (object) ['total' => '275.00'], 'USD'))->toBe('275.00')
        ->and($service->amountFor('hall', (object) ['estimate_deposit' => '75.00'], 'USD'))->toBe('75.00')
        ->and($service->amountFor('restaurant', (object) ['guests' => 3], 'USD'))->toBe('30.00')
        ->and($service->amountFor('skybar', (object) ['deposit' => '20.00'], 'USD'))->toBe('20.00');
});

it('accepts a Bakong transaction only when receiver amount and currency match', function (): void {
    config([
        'services.bakong.api_url' => 'https://api-bakong.test',
        'services.bakong.api_token' => 'test-token',
        'services.bakong.account_id' => 'hotel@bank',
    ]);
    Http::fake([
        'api-bakong.test/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 0,
            'data' => [
                'hash' => 'verified-hash-123',
                'toAccountId' => 'hotel@bank',
                'amount' => 30,
                'currency' => 'USD',
            ],
        ]),
    ]);
    $payment = new BookingPayment(['amount' => '30.00', 'currency' => 'USD']);

    $result = (new BakongPaymentService)->verifyTransaction($payment, str_repeat('a', 32));

    expect($result['found'])->toBeTrue()
        ->and($result['transaction']['hash'])->toBe('verified-hash-123');
    Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer test-token')
        && $request['md5'] === str_repeat('a', 32));
});

it('rejects a Bakong transaction for the wrong merchant amount or currency', function (): void {
    config([
        'services.bakong.api_url' => 'https://api-bakong.test',
        'services.bakong.api_token' => 'test-token',
        'services.bakong.account_id' => 'hotel@bank',
    ]);
    Http::fake([
        'api-bakong.test/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 0,
            'data' => [
                'hash' => 'wrong-payment',
                'toAccountId' => 'another-account@bank',
                'amount' => 29,
                'currency' => 'KHR',
            ],
        ]),
    ]);
    $payment = new BookingPayment(['amount' => '30.00', 'currency' => 'USD']);

    expect(fn () => (new BakongPaymentService)->verifyTransaction($payment, str_repeat('b', 32)))
        ->toThrow(RuntimeException::class, 'do not match this payment');
});

it('validates an official SDK dynamic KHQR before marking its payment paid', function (): void {
    config([
        'services.bakong.api_url' => 'https://api-bakong.test',
        'services.bakong.api_token' => 'test-token',
        'services.bakong.account_id' => 'test@bank',
        'services.bakong.merchant_name' => 'Test Hotel',
        'services.bakong.merchant_city' => 'PHNOM PENH',
        'services.bakong.merchant_id' => '123456',
        'services.bakong.acquiring_bank' => 'Test Bank',
        'services.bakong.merchant_category_code' => '7011',
    ]);
    Http::fake([
        'api-bakong.test/v1/check_transaction_by_md5' => Http::response([
            'responseCode' => 0,
            'data' => [
                'hash' => 'verified-hash-456',
                'toAccountId' => 'test@bank',
                'amount' => 30,
                'currency' => 'USD',
            ],
        ]),
    ]);
    $user = User::factory()->create(['email_verified_at' => now()]);
    $token = apiTokenFor($user);
    $booking = RestaurantReservation::query()->create([
        'user_id' => $user->id,
        'reference' => 'DIN-TEST',
        'guest_name' => 'Test Customer',
        'email' => $user->email,
        'phone' => '',
        'reservation_date' => now()->addDay()->toDateString(),
        'reservation_time' => '18:00',
        'guests' => 3,
        'table_size' => 4,
        'occasion' => 'Dinner',
        'seating' => 'indoor',
        'package_request' => 'none',
        'status' => 'pending',
    ]);
    $payment = BookingPayment::query()->create([
        'service_type' => 'restaurant',
        'booking_id' => $booking->id,
        'customer_id' => $user->id,
        'booking_reference' => 'DIN-TEST',
        'payment_reference' => 'PAY-TEST-REFERENCE',
        'merchant_reference' => 'PAY-TEST-REFERENCE',
        'payment_method' => 'khqr',
        'amount' => '30.00',
        'currency' => 'USD',
        'status' => 'pending',
        'verification_status' => 'unverified',
        'expires_at' => now()->addMinutes(10),
    ]);
    $qr = '00020101021230360009test@bank01061234560209Test Bank5204701153038405402305802KH5910Test Hotel6010PHNOM PENH62220118PAY-TEST-REFERENCE993400131798369339316011317983696393166304B904';

    $this->postJson('/api/payments/'.$payment->id.'/verify', ['qr' => $qr], ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('data.status', 'paid')
        ->assertJsonPath('data.transactionReference', 'verified-hash-456');

    $this->postJson('/api/payments/'.$payment->id.'/verify', ['qr' => $qr], ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('data.status', 'paid');
    $anotherUserToken = apiTokenFor(User::factory()->create(['email_verified_at' => now()]));
    $this->getJson('/api/payments/'.$payment->id, ['Authorization' => 'Bearer '.$anotherUserToken])->assertNotFound();
    Http::assertSentCount(1);

    expect($payment->fresh()->verification_status)->toBe('verified');
});
