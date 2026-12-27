<?php

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeRoomType(array $overrides = []): RoomType
{
    return RoomType::create(array_merge([
        'thumbnail' => 'room-types/thumbnail.jpg',
        'price' => 120,
        'name' => 'Deluxe',
        'star' => 4,
        'accessories' => ['Wi-Fi', 'Minibar'],
        'description' => 'A comfortable deluxe room.',
        'size' => '38 m²',
        'max_adults' => 2,
        'max_children' => 1,
        'photos' => ['room-types/thumbnail.jpg'],
    ], $overrides));
}

function bookingTokenFor(User $user): string
{
    $plainTextToken = Str::random(64);

    $user->apiTokens()->create([
        'token_hash' => hash('sha256', $plainTextToken),
        'expires_at' => now()->addDay(),
    ]);

    return $plainTextToken;
}

it('lists room types with availability and amenities', function () {
    $roomType = makeRoomType();
    Room::create([
        'room_type_id' => $roomType->id,
        'title' => 'Room 101',
        'floor' => 'First Floor',
    ]);

    $response = $this->getJson('/api/room-types');

    $response->assertOk()
        ->assertJsonPath('data.0.name', 'Deluxe')
        ->assertJsonPath('data.0.available', 1)
        ->assertJsonPath('data.0.amenities.0', 'Wi-Fi');
});

it('shows a single room type', function () {
    $roomType = makeRoomType(['name' => 'Suite']);

    $this->getJson('/api/room-types/'.$roomType->id)
        ->assertOk()
        ->assertJsonPath('data.name', 'Suite');
});

it('validates date filters on the room list', function () {
    makeRoomType();

    $this->getJson('/api/room-types?checkIn=2026-01-01&checkOut=2026-01-05')
        ->assertOk();

    $this->getJson('/api/room-types?checkIn=2026-01-05&checkOut=2026-01-01')
        ->assertUnprocessable();
});

it('creates a booking and returns its reference and total', function () {
    $roomType = makeRoomType(['price' => 150]);
    Room::create(['room_type_id' => $roomType->id, 'title' => 'Suite 1', 'floor' => 'First Floor']);
    $user = User::factory()->create([
        'name' => 'Jamie Guest',
        'email' => 'jamie@example.com',
        'phone' => '+85512345678',
    ]);

    $response = $this->postJson('/api/bookings', [
        'roomId' => $roomType->id,
        'guestName' => 'Jamie Guest',
        'email' => 'jamie@example.com',
        'phone' => '+855 12 345 678',
        'checkIn' => now()->addDay()->format('Y-m-d'),
        'checkOut' => now()->addDays(3)->format('Y-m-d'),
        'adults' => 2,
        'children' => 0,
    ], ['Authorization' => 'Bearer '.bookingTokenFor($user)]);

    $response->assertCreated()
        ->assertJsonPath('data.guestName', 'Jamie Guest')
        ->assertJsonPath('data.nights', 2)
        ->assertJsonPath('data.total', 300);

    $this->assertDatabaseHas('bookings', [
        'reference' => $response->json('data.reference'),
        'room_type_id' => $roomType->id,
        'email' => 'jamie@example.com',
    ]);
});

it('associates a booking with the signed-in user', function () {
    $roomType = makeRoomType();
    Room::create(['room_type_id' => $roomType->id, 'title' => 'Room 1', 'floor' => 'First Floor']);
    $user = User::factory()->create(['email' => 'member@example.com']);
    $token = bookingTokenFor($user);

    $response = $this->postJson('/api/bookings', [
        'roomId' => $roomType->id,
        'guestName' => $user->name,
        'email' => $user->email,
        'phone' => '+855 12 345 678',
        'checkIn' => now()->addDay()->format('Y-m-d'),
        'checkOut' => now()->addDays(2)->format('Y-m-d'),
        'adults' => 1,
        'children' => 0,
    ], ['Authorization' => 'Bearer '.$token]);

    $response->assertCreated();
    expect(Booking::query()->first()->user_id)->toBe($user->id);
});

it('rejects a booking when no room is available', function () {
    $roomType = makeRoomType(['max_adults' => 2]);

    $this->postJson('/api/bookings', [
        'roomId' => $roomType->id,
        'guestName' => 'Jamie Guest',
        'email' => 'jamie@example.com',
        'phone' => '+855 12 345 678',
        'checkIn' => now()->addDay()->format('Y-m-d'),
        'checkOut' => now()->addDays(2)->format('Y-m-d'),
        'adults' => 2,
        'children' => 0,
    ], ['Authorization' => 'Bearer '.bookingTokenFor(User::factory()->create())])->assertUnprocessable();
});
