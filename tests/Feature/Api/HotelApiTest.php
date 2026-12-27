<?php

use App\Models\Admin;
use App\Models\Attraction;
use App\Models\Booking;
use App\Models\ConciergeActivity;
use App\Models\HallCateringOption;
use App\Models\HallEquipment;
use App\Models\HallOption;
use App\Models\HallPackage;
use App\Models\HallVenue;
use App\Models\RestaurantOccasion;
use App\Models\RestaurantPackage;
use App\Models\RestaurantSeating;
use App\Models\RestaurantTimeSlot;
use App\Models\RoomType;
use App\Models\SiteSetting;
use App\Models\SkybarArea;
use App\Models\SkybarOccasion;
use App\Models\SkybarSeatingOption;
use App\Models\User;
use Database\Seeders\HotelContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(HotelContentSeeder::class);
});

it('returns the public site content', function () {
    $this->getJson('/api/site')
        ->assertOk()
        ->assertJsonPath('data.settings.hotelName', 'StayEasy')
        ->assertJsonCount(4, 'data.experiences')
        ->assertJsonCount(5, 'data.gallery');
});

it('returns attraction and concierge catalog data', function () {
    $this->getJson('/api/attractions')
        ->assertOk()
        ->assertJsonCount(4, 'data.attractions')
        ->assertJsonCount(6, 'data.activities')
        ->assertJsonStructure(['data' => ['hotelMapQuery']]);
});

it('accepts a concierge inquiry', function () {
    $attraction = Attraction::query()->firstOrFail();
    $activity = ConciergeActivity::query()->firstOrFail();

    $response = $this->postJson('/api/concierge-inquiries', [
        'attractionId' => $attraction->id,
        'activity' => $activity->name,
        'date' => now()->addDay()->format('Y-m-d'),
        'guests' => 3,
        'guestName' => 'Concierge Guest',
        'email' => 'guest@example.com',
        'phone' => '+855 12 345 678',
        'contact' => 'guest@example.com',
        'notes' => 'Would like a guided visit.',
    ]);

    $response->assertCreated()->assertJsonPath('data.status', 'requested');
    $this->assertDatabaseHas('concierge_inquiries', [
        'attraction_name' => $attraction->name,
        'contact' => 'guest@example.com',
    ]);
});

it('returns hall catalog and accepts a hall request with an estimate', function () {
    $this->getJson('/api/halls')
        ->assertOk()
        ->assertJsonCount(3, 'data.venues')
        ->assertJsonCount(4, 'data.equipment');

    $venue = HallVenue::query()->firstOrFail();
    $eventType = HallOption::query()->where('type', 'event_type')->value('name');
    $seating = HallOption::query()->where('type', 'seating')->value('name');
    $equipment = HallEquipment::query()->take(2)->pluck('id')->all();
    $catering = HallCateringOption::query()->firstOrFail();
    $package = HallPackage::query()->firstOrFail();
    $customer = User::factory()->create(['email' => 'account@example.com', 'phone' => '+85512345678']);

    $response = $this->postJson('/api/hall-requests', [
        'guestName' => 'Event Guest',
        'email' => 'event@example.com',
        'phone' => '+855 12 345 678',
        'requestType' => 'quote',
        'venueId' => $venue->id,
        'eventType' => $eventType,
        'eventDate' => now()->addDays(10)->format('Y-m-d'),
        'startTime' => '10:00',
        'duration' => 4,
        'guests' => 50,
        'seating' => $seating,
        'equipment' => $equipment,
        'cateringId' => $catering->id,
        'packageId' => $package->id,
        'notes' => 'Please set up the stage.',
    ], ['Authorization' => 'Bearer '.apiTokenFor($customer)]);

    $response->assertCreated()
        ->assertJsonPath('data.venue', $venue->name)
        ->assertJsonPath('data.status', 'pending');

    expect($response->json('data.estimate.total'))->toBeGreaterThan(0);
    $this->assertDatabaseHas('hall_requests', [
        'reference' => $response->json('data.reference'),
        'venue_name' => $venue->name,
        'user_id' => $customer->id,
        'email' => $customer->email,
    ]);
});

it('accepts restaurant and skybar reservations for the authenticated customer', function () {
    $this->getJson('/api/restaurant')->assertOk();
    $this->getJson('/api/skybar')->assertOk();
    $user = User::factory()->create(['email' => 'customer@example.com', 'phone' => '+85512345678']);
    $headers = ['Authorization' => 'Bearer '.apiTokenFor($user)];

    $restaurant = $this->postJson('/api/restaurant-reservations', [
        'guestName' => 'Dining Guest',
        'email' => 'dining@example.com',
        'phone' => '+855 12 345 678',
        'date' => now()->addDay()->format('Y-m-d'),
        'time' => RestaurantTimeSlot::query()->value('time'),
        'guests' => 4,
        'occasion' => RestaurantOccasion::query()->value('name'),
        'seating' => RestaurantSeating::query()->value('value'),
        'packageRequest' => RestaurantPackage::query()->value('value'),
        'dietaryNotes' => 'One vegetarian guest.',
    ], $headers);
    $restaurant->assertCreated()->assertJsonPath('data.status', 'pending');

    $area = SkybarArea::query()->firstOrFail();
    $skybar = $this->postJson('/api/skybar-reservations', [
        'guestName' => 'Skybar Guest',
        'email' => 'skybar@example.com',
        'phone' => '+855 12 345 678',
        'areaId' => $area->id,
        'date' => now()->addDay()->format('Y-m-d'),
        'time' => '18:00',
        'guests' => 2,
        'seating' => SkybarSeatingOption::query()->value('name'),
        'occasion' => SkybarOccasion::query()->value('name'),
        'requests' => 'Anniversary celebration.',
    ], $headers);
    $skybar->assertCreated()
        ->assertJsonPath('data.area', $area->name)
        ->assertJsonPath('data.status', 'pending');

    $this->assertDatabaseHas('restaurant_reservations', ['email' => $user->email, 'user_id' => $user->id]);
    $this->assertDatabaseHas('skybar_reservations', ['area_name' => $area->name, 'user_id' => $user->id]);
});

it('registers, authenticates and signs out a user', function () {
    $register = $this->postJson('/api/auth/register', [
        'name' => 'Alex Member',
        'email' => 'alex@example.com',
        'phone' => '+85512345678',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'terms_accepted' => true,
    ]);

    $register->assertCreated()
        ->assertJsonPath('data.user.email', 'alex@example.com')
        ->assertJsonPath('data.user.phone', '+85512345678')
        ->assertJsonPath('data.emailVerificationRequired', true)
        ->assertJsonStructure(['data' => ['token']]);

    $token = $register->json('data.token');

    $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonPath('data.name', 'Alex Member');

    $this->postJson('/api/auth/logout', [], ['Authorization' => 'Bearer '.$token])
        ->assertOk();

    $this->getJson('/api/auth/me', ['Authorization' => 'Bearer '.$token])
        ->assertUnauthorized();
});

it('lists only bookings associated with the member account', function () {
    $user = User::factory()->create(['email' => 'member@example.com']);
    $token = apiTokenFor($user);

    $roomType = RoomType::create([
        'thumbnail' => 'room-types/room.jpg',
        'price' => 100,
        'name' => 'Classic',
        'star' => 3,
        'accessories' => [],
        'max_adults' => 2,
        'max_children' => 0,
    ]);

    Booking::create([
        'user_id' => $user->id,
        'room_type_id' => $roomType->id,
        'reference' => 'SE-TESTMEMBER',
        'guest_name' => 'Member Guest',
        'email' => 'member@example.com',
        'check_in' => now()->addDay(),
        'check_out' => now()->addDays(2),
        'adults' => 2,
        'children' => 0,
        'status' => 'confirmed',
        'total' => 100,
    ]);

    $this->getJson('/api/account/bookings', ['Authorization' => 'Bearer '.$token])
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reference', 'SE-TESTMEMBER');
});

it('protects admin routes and lets administrators update bookings', function () {
    $roomType = RoomType::create([
        'thumbnail' => 'room-types/room.jpg',
        'price' => 100,
        'name' => 'Classic',
        'star' => 3,
        'accessories' => [],
        'max_adults' => 2,
        'max_children' => 0,
    ]);

    $booking = Booking::create([
        'room_type_id' => $roomType->id,
        'reference' => 'SE-ADMINTEST',
        'guest_name' => 'Admin Guest',
        'email' => 'admin-guest@example.com',
        'check_in' => now()->addDay(),
        'check_out' => now()->addDays(2),
        'adults' => 1,
        'children' => 0,
        'status' => 'pending',
        'total' => 100,
    ]);

    $member = User::factory()->create();
    $memberToken = apiTokenFor($member);

    $this->getJson('/api/admin/bookings', ['Authorization' => 'Bearer '.$memberToken])
        ->assertUnauthorized();

    $admin = Admin::factory()->create();
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');

    $this->getJson('/api/admin/bookings', ['Authorization' => 'Bearer '.$adminToken])
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->patchJson('/api/admin/bookings/'.$booking->id, ['status' => 'confirmed'], [
        'Authorization' => 'Bearer '.$adminToken,
    ])->assertOk()->assertJsonPath('data.status', 'approved');

    expect($booking->fresh()->status)->toBe('approved');
});

it('lets administrators create room types and attractions with images', function () {
    Storage::fake('uploads');

    $admin = Admin::factory()->create();
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');
    $headers = ['Authorization' => 'Bearer '.$adminToken, 'Accept' => 'application/json'];

    $roomResponse = $this->post('/api/admin/room-types', [
        'name' => 'Garden Room',
        'price' => 95,
        'star' => 3,
        'size' => '24 m²',
        'description' => 'A quiet room overlooking the garden.',
        'max_adults' => 2,
        'max_children' => 1,
        'inventory' => 2,
        'floor' => 'First Floor',
        'accessories' => ['Wi-Fi', 'Garden view'],
        'thumbnail' => fakeUploadedImage('room.png'),
    ], $headers);

    $roomResponse->assertCreated()->assertJsonPath('data.name', 'Garden Room');
    $this->assertDatabaseCount('rooms', 2);

    $createdRoom = $roomResponse->json('data');
    $this->post('/api/admin/room-types/'.$createdRoom['id'], [
        'name' => 'Garden Room',
        'price' => 105,
        'star' => 3,
        'size' => '24 m²',
        'description' => 'A quiet room overlooking the garden.',
        'max_adults' => 2,
        'max_children' => 1,
        'inventory' => 2,
        'floor' => 'First Floor',
        'accessories' => ['Wi-Fi', 'Garden view'],
        'thumbnail' => fakeUploadedImage('room-new.png'),
    ], $headers)->assertOk();

    $updatedRoom = RoomType::query()->where('name', 'Garden Room')->firstOrFail();
    expect($updatedRoom->photos)->toContain($updatedRoom->thumbnail)
        ->not->toContain($createdRoom['thumbnailPath']);
    Storage::disk('uploads')->assertMissing(str_replace('uploads/', '', $createdRoom['thumbnailPath']));

    $attractionResponse = $this->post('/api/admin/attractions', [
        'name' => 'Harbor Walk',
        'category' => 'Scenic walks',
        'description' => 'A gentle walk along the water.',
        'hours' => 'Open all day',
        'distance' => '2 km',
        'travel_time' => '6 min by car',
        'map_query' => 'harbor walk',
        'tip' => 'Best at sunset.',
        'sort_order' => 5,
        'is_active' => '1',
        'image' => fakeUploadedImage('harbor.png'),
    ], $headers);

    $attractionResponse->assertCreated()->assertJsonPath('data.name', 'Harbor Walk');
    $this->assertDatabaseHas('attractions', ['name' => 'Harbor Walk', 'is_active' => true]);
});

it('lets administrators update hotel settings and makes them public', function () {
    Storage::fake('uploads');

    $admin = Admin::factory()->create();
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');
    $headers = ['Authorization' => 'Bearer '.$adminToken, 'Accept' => 'application/json'];

    $this->post('/api/admin/site-settings', [
        'hotel_name' => 'StayEasy Harbour',
        'address' => '1 Seafront Road',
        'phone' => '+1 555 0100',
        'email' => 'hello@stayeasy.test',
    ], $headers)->assertOk()->assertJsonPath('data.hotelName', 'StayEasy Harbour');

    $this->getJson('/api/site')
        ->assertOk()
        ->assertJsonPath('data.settings.hotelName', 'StayEasy Harbour')
        ->assertJsonPath('data.settings.address', '1 Seafront Road');

    $this->post('/api/admin/site-settings', [
        'hotel_name' => 'StayEasy Harbour',
        'address' => '1 Seafront Road',
        'phone' => '+1 555 0100',
        'email' => 'hello@stayeasy.test',
        'remove_hero_image' => '1',
    ], $headers)->assertOk()->assertJsonPath('data.heroImage', null);

    $this->getJson('/api/site')
        ->assertOk()
        ->assertJsonPath('data.settings.heroImage', null);
});

it('stores the Attractions hero separately and preserves it when uploads fail', function () {
    Storage::fake('uploads');

    $admin = Admin::factory()->create();
    $adminToken = $this->postJson('/api/admin/auth/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json('data.token');
    $headers = ['Authorization' => 'Bearer '.$adminToken, 'Accept' => 'application/json'];
    $settings = [
        'hotel_name' => 'StayEasy',
        'address' => '1 Seafront Road',
        'phone' => '+1 555 0100',
        'email' => 'hello@stayeasy.test',
    ];

    $this->post('/api/admin/site-settings', $settings + [
        'attractions_hero_image' => fakeUploadedImage('attractions-hero.png'),
    ], $headers)->assertOk()->assertJsonStructure(['data' => ['attractionsHeroImage']]);

    $savedPath = SiteSetting::query()->firstOrFail()->attractions_hero_image;
    expect($savedPath)->toStartWith('uploads/');
    Storage::disk('uploads')->assertExists(Str::after($savedPath, 'uploads/'));
    $this->getJson('/api/attractions')->assertOk()->assertJsonPath('data.heroImage', config('app.url').'/'.$savedPath);

    $this->post('/api/admin/site-settings', $settings + [
        'attractions_hero_image' => UploadedFile::fake()->create('malware.php', 1, 'application/x-php'),
    ], $headers)->assertUnprocessable();
    $this->post('/api/admin/site-settings', $settings + [
        'attractions_hero_image' => UploadedFile::fake()->create('oversized.jpg', 4097, 'image/jpeg'),
    ], $headers)->assertUnprocessable();

    expect(SiteSetting::query()->firstOrFail()->attractions_hero_image)->toBe($savedPath);
    Storage::disk('uploads')->assertExists(Str::after($savedPath, 'uploads/'));
});
