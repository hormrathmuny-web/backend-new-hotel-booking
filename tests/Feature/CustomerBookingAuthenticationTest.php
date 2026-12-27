<?php

use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

it('rejects unauthenticated room, hall, restaurant, and skybar booking submissions', function () {
    foreach (['/api/bookings', '/api/hall-requests', '/api/restaurant-reservations', '/api/skybar-reservations'] as $endpoint) {
        $this->postJson($endpoint, [])->assertUnauthorized();
    }

    expect(DB::table('bookings')->count())->toBe(0)
        ->and(DB::table('hall_requests')->count())->toBe(0)
        ->and(DB::table('restaurant_reservations')->count())->toBe(0)
        ->and(DB::table('skybar_reservations')->count())->toBe(0);
});

it('registers a customer with unique phone and terms acceptance, then requires email verification before booking', function () {
    Notification::fake();

    $response = $this->postJson('/api/auth/register', [
        'name' => 'Taylor Customer',
        'email' => 'taylor@example.test',
        'phone' => '+855 12 345 678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertCreated()
        ->assertJsonPath('data.user.emailVerified', false)
        ->assertJsonPath('data.user.phone', '+85512345678')
        ->assertJsonPath('data.user.phoneVerified', false);

    $user = User::query()->where('email', 'taylor@example.test')->firstOrFail();
    expect($user->terms_accepted_at)->not->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);

    $token = $response->json('data.token');
    $this->postJson('/api/bookings', [], ['Authorization' => 'Bearer '.$token])->assertForbidden();

    $verificationUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);
    $this->get($verificationUrl)->assertOk()->assertSee('Email verified');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('data.emailVerified', true);
});

it('registers a leading-zero phone through the Laravel registration form', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Web Form Customer',
        'email' => 'web-form@example.test',
        'phone' => '0973500181',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => '1',
    ])->assertRedirect('/home');

    $user = User::query()->where('email', 'web-form@example.test')->firstOrFail();
    expect($user->phone)->toBe('0973500181')
        ->and(Hash::check('StrongPassword123!', $user->password))->toBeTrue();
});

it('stores a zero-prefixed phone as a string and allows email and normalized phone login', function () {
    $registration = $this->postJson('/api/auth/register', [
        'name' => 'Zero Phone Customer',
        'email' => 'zero-phone@example.test',
        'phone' => '0973500181',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertCreated()->assertJsonPath('data.user.phone', '0973500181');

    $user = User::query()->where('email', 'zero-phone@example.test')->firstOrFail();
    expect($user->phone)->toBe('0973500181');

    $this->postJson('/api/auth/login', [
        'identifier' => 'zero-phone@example.test',
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('data.user.id', $user->id);

    $this->postJson('/api/auth/login', [
        'identifier' => '097 350 0181',
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('data.user.id', $user->id);

    expect($registration->json('data.user.id'))->toBe($user->id);
});

it('allows a country-code phone to register and sign in after normalization', function () {
    Notification::fake();
    $registration = $this->postJson('/api/auth/register', [
        'name' => 'Country Code Customer',
        'email' => 'member@example.test',
        'phone' => '+855 12 345 678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertCreated()->assertJsonPath('data.user.phone', '+85512345678');
    $user = User::query()->where('email', 'member@example.test')->firstOrFail();

    expect($registration->json('data.user.id'))->toBe($user->id);

    $this->postJson('/api/auth/login', [
        'identifier' => '(+855) 12-345-678',
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('data.user.id', $user->id);

    $this->postJson('/api/auth/login', [
        'identifier' => $user->email,
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('data.user.id', $user->id);

    $this->postJson('/api/auth/register', [
        'name' => 'Duplicate Customer',
        'email' => 'duplicate@example.test',
        'phone' => '+855 12 345 678',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('phone')
        ->assertJsonPath('errors.phone.0', 'This phone number is already registered.');
});

it('rejects duplicate emails with a registration validation message', function () {
    User::factory()->create([
        'email' => 'already-used@example.test',
        'phone' => '+85512345678',
    ]);

    $this->postJson('/api/auth/register', [
        'name' => 'Duplicate Email',
        'email' => 'already-used@example.test',
        'phone' => '+85598765432',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('converts a concurrent duplicate phone insert into a registration validation message', function () {
    $competitorInserted = false;
    User::creating(function (User $user) use (&$competitorInserted): void {
        if ($user->email !== 'racing-customer@example.test' || $competitorInserted) {
            return;
        }

        $competitorInserted = true;
        User::query()->create([
            'name' => 'Concurrent Customer',
            'email' => 'concurrent-customer@example.test',
            'phone' => '0973500181',
            'password' => 'Password123!',
        ]);
    });

    $this->postJson('/api/auth/register', [
        'name' => 'Racing Customer',
        'email' => 'racing-customer@example.test',
        'phone' => '0973500181',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertUnprocessable()
        ->assertJsonPath('errors.phone.0', 'This phone number is already registered.');

    $this->assertDatabaseMissing('users', ['email' => 'racing-customer@example.test']);
});

it('converts a concurrent duplicate phone insert in the Laravel registration form into a field error', function () {
    $competitorInserted = false;
    User::creating(function (User $user) use (&$competitorInserted): void {
        if ($user->email !== 'racing-web@example.test' || $competitorInserted) {
            return;
        }

        $competitorInserted = true;
        User::query()->create([
            'name' => 'Concurrent Web Customer',
            'email' => 'concurrent-web@example.test',
            'phone' => '0973500181',
            'password' => 'Password123!',
        ]);
    });

    $this->from('/register')->post('/register', [
        'name' => 'Racing Web Customer',
        'email' => 'racing-web@example.test',
        'phone' => '0973500181',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => '1',
    ])->assertRedirect('/register')
        ->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);

    $this->assertDatabaseMissing('users', ['email' => 'racing-web@example.test']);
});

it('returns clear duplicate email and phone messages from the web registration form', function () {
    User::factory()->create([
        'email' => 'existing-web@example.test',
        'phone' => '0973500181',
    ]);
    $payload = [
        'name' => 'Duplicate Web Customer',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => '1',
    ];

    $this->from('/register')->post('/register', $payload + [
        'email' => 'existing-web@example.test',
        'phone' => '0973500182',
    ])->assertRedirect('/register')
        ->assertSessionHasErrors(['email' => 'Unable to register with these details.']);

    $this->from('/register')->post('/register', $payload + [
        'email' => 'new-web@example.test',
        'phone' => '0973500181',
    ])->assertRedirect('/register')
        ->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);
});

it('reports missing registration fields and mismatched passwords without creating an account', function () {
    $this->postJson('/api/auth/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'phone', 'password', 'terms_accepted']);

    $this->postJson('/api/auth/register', [
        'name' => 'Mismatch Customer',
        'email' => 'mismatch@example.test',
        'phone' => '+85512345678',
        'password' => 'Password123!',
        'password_confirmation' => 'Different123!',
        'terms_accepted' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.test']);
});

it('associates a verified new customer with a room booking', function () {
    Notification::fake();
    $roomType = RoomType::query()->create([
        'thumbnail' => 'room-types/test.jpg',
        'price' => 125,
        'name' => 'Booking Test Room',
        'star' => 4,
        'accessories' => [],
        'max_adults' => 2,
        'max_children' => 1,
    ]);
    Room::query()->create(['room_type_id' => $roomType->id, 'title' => 'Room 101', 'floor' => 'First Floor']);

    $registration = $this->postJson('/api/auth/register', [
        'name' => 'Booking Customer',
        'email' => 'booking-customer@example.test',
        'phone' => '0973500181',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms_accepted' => true,
    ])->assertCreated();
    $user = User::query()->where('email', 'booking-customer@example.test')->firstOrFail();
    $user->markEmailAsVerified();

    $booking = $this->postJson('/api/bookings', [
        'guestName' => 'Booking Customer',
        'email' => 'booking-customer@example.test',
        'phone' => '0973500181',
        'roomId' => $roomType->id,
        'checkIn' => now()->addDays(10)->toDateString(),
        'checkOut' => now()->addDays(12)->toDateString(),
        'adults' => 2,
        'children' => 0,
    ], ['Authorization' => 'Bearer '.$registration->json('data.token')])->assertCreated();

    $this->assertDatabaseHas('bookings', [
        'reference' => $booking->json('data.reference'),
        'user_id' => $user->id,
        'email' => $user->email,
        'phone' => '0973500181',
    ]);
});
