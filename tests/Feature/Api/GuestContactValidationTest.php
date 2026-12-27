<?php

use App\Models\Attraction;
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
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SkybarArea;
use App\Models\SkybarOccasion;
use App\Models\SkybarSeatingOption;
use App\Models\User;
use Database\Seeders\HotelContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(HotelContentSeeder::class);
    $this->withoutMiddleware(ThrottleRequests::class);
});

it('requires authentication and valid customer details on every booking endpoint', function () {
    $room = RoomType::create([
        'thumbnail' => 'room-types/room.jpg', 'price' => 100, 'name' => 'Classic',
        'star' => 3, 'accessories' => [], 'max_adults' => 2, 'max_children' => 1,
    ]);
    Room::create(['room_type_id' => $room->id, 'title' => 'Room 101', 'floor' => 'First Floor']);

    $venue = HallVenue::query()->firstOrFail();
    $area = SkybarArea::query()->firstOrFail();
    $attraction = Attraction::query()->firstOrFail();
    $user = User::factory()->create(['phone' => '+85512345678']);
    $bookingHeaders = ['Authorization' => 'Bearer '.apiTokenFor($user)];

    $cases = [
        '/api/bookings' => [
            'roomId' => $room->id, 'checkIn' => now()->addDay()->format('Y-m-d'),
            'checkOut' => now()->addDays(2)->format('Y-m-d'), 'adults' => 1, 'children' => 0,
        ],
        '/api/hall-requests' => [
            'requestType' => 'quote', 'venueId' => $venue->id,
            'eventType' => HallOption::query()->where('type', 'event_type')->value('name'),
            'eventDate' => now()->addDays(10)->format('Y-m-d'), 'startTime' => '10:00', 'duration' => 2,
            'guests' => 10, 'seating' => HallOption::query()->where('type', 'seating')->value('name'),
            'equipment' => HallEquipment::query()->take(1)->pluck('id')->all(),
            'cateringId' => HallCateringOption::query()->value('id'), 'packageId' => HallPackage::query()->value('id'),
        ],
        '/api/restaurant-reservations' => [
            'date' => now()->addDay()->format('Y-m-d'), 'time' => RestaurantTimeSlot::query()->value('time'),
            'guests' => 2, 'occasion' => RestaurantOccasion::query()->value('name'),
            'seating' => RestaurantSeating::query()->value('value'),
            'packageRequest' => RestaurantPackage::query()->value('value'),
        ],
        '/api/skybar-reservations' => [
            'areaId' => $area->id, 'date' => now()->addDay()->format('Y-m-d'), 'time' => '18:00',
            'guests' => 2, 'seating' => SkybarSeatingOption::query()->value('name'),
            'occasion' => SkybarOccasion::query()->value('name'),
        ],
        '/api/concierge-inquiries' => [
            'attractionId' => $attraction->id,
            'activity' => ConciergeActivity::query()->value('name'), 'guests' => 2,
        ],
    ];

    foreach ($cases as $endpoint => $serviceData) {
        $headers = $endpoint === '/api/concierge-inquiries' ? [] : $bookingHeaders;
        $valid = $serviceData + [
            'guestName' => 'Taylor Guest', 'email' => 'taylor@example.com', 'phone' => '+855 12 345 678',
        ];

        foreach (['guestName' => 'name', 'email' => 'email', 'phone' => 'phone'] as $field => $errorKey) {
            $missing = $valid;
            unset($missing[$field]);
            $this->postJson($endpoint, $missing, $headers)->assertUnprocessable()->assertJsonValidationErrors($errorKey);

            $invalid = $valid;
            $invalid[$field] = match ($field) {
                'guestName' => 'X',
                'email' => 'not-an-email',
                'phone' => '123abc4567',
            };
            $this->postJson($endpoint, $invalid, $headers)->assertUnprocessable()->assertJsonValidationErrors($errorKey);
        }

        if ($endpoint !== '/api/concierge-inquiries') {
            $this->postJson($endpoint, $valid)->assertUnauthorized();
        }
        $this->postJson($endpoint, $valid, $headers)->assertCreated();
    }
});
