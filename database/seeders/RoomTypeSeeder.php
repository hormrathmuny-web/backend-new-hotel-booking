<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

class RoomTypeSeeder extends Seeder
{
    /** @var array<int, array{name: string, image: string, price: float, inventory: int, adults: int, children: int, size: string, description: string, amenities: array<int, string>, photos: array<int, string>}> */
    private array $roomTypes = [
        [
            'name' => 'Standard', 'image' => 'theme/img/room-1.jpg', 'price' => 25, 'inventory' => 6,
            'adults' => 2, 'children' => 1, 'size' => '24 m²',
            'description' => 'A calm, comfortable room with the essentials for an easy stay.',
            'amenities' => ['Queen bed', 'Air conditioning', 'Wi-Fi', 'Private bathroom', 'Work desk'],
            'photos' => ['theme/img/room-1.jpg', 'theme/img/room-2.jpg'],
        ],
        [
            'name' => 'Deluxe', 'image' => 'theme/img/room-2.jpg', 'price' => 45, 'inventory' => 4,
            'adults' => 2, 'children' => 2, 'size' => '32 m²',
            'description' => 'A little more space to stretch out, with a comfortable sitting area.',
            'amenities' => ['King bed', 'Sitting area', 'Air conditioning', 'Wi-Fi', 'Private bathroom', 'Tea & coffee'],
            'photos' => ['theme/img/room-2.jpg', 'theme/img/room-1.jpg'],
        ],
        [
            'name' => 'Suite', 'image' => 'theme/img/room-3.jpg', 'price' => 80, 'inventory' => 2,
            'adults' => 2, 'children' => 2, 'size' => '48 m²',
            'description' => 'A separate lounge and a little extra room to make yourself at home.',
            'amenities' => ['King bed', 'Separate lounge', 'Air conditioning', 'Wi-Fi', 'Private bathroom', 'Mini fridge'],
            'photos' => ['theme/img/room-3.jpg', 'theme/img/room-1.jpg'],
        ],
        [
            'name' => 'Family', 'image' => 'theme/img/room-3.jpg', 'price' => 95, 'inventory' => 3,
            'adults' => 3, 'children' => 3, 'size' => '56 m²',
            'description' => 'Room for the whole family, with flexible sleeping space and room to unwind.',
            'amenities' => ['King bed + twin beds', 'Family seating area', 'Air conditioning', 'Wi-Fi', 'Private bathroom', 'Mini fridge'],
            'photos' => ['theme/img/room-3.jpg', 'theme/img/room-2.jpg'],
        ],
    ];

    public function run(): void
    {
        if (RoomType::query()->exists()) {
            return;
        }

        foreach ($this->roomTypes as $roomTypeData) {
            $roomType = RoomType::updateOrCreate(
                ['name' => $roomTypeData['name']],
                [
                    'thumbnail' => $roomTypeData['image'],
                    'price' => $roomTypeData['price'],
                    'star' => 4,
                    'accessories' => $roomTypeData['amenities'],
                    'description' => $roomTypeData['description'],
                    'size' => $roomTypeData['size'],
                    'max_adults' => $roomTypeData['adults'],
                    'max_children' => $roomTypeData['children'],
                    'photos' => $roomTypeData['photos'],
                ],
            );

            $existingRooms = $roomType->rooms()->count();
            for ($number = $existingRooms + 1; $number <= $roomTypeData['inventory']; $number++) {
                Room::create([
                    'room_type_id' => $roomType->id,
                    'title' => $roomTypeData['name'].' '.$number,
                    'floor' => 'Ground Floor',
                ]);
            }
        }
    }
}
