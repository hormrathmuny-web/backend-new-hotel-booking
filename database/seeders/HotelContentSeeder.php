<?php

namespace Database\Seeders;

use App\Models\Attraction;
use App\Models\ConciergeActivity;
use App\Models\GalleryImage;
use App\Models\HallCateringOption;
use App\Models\HallEquipment;
use App\Models\HallOption;
use App\Models\HallPackage;
use App\Models\HallSetting;
use App\Models\HallVenue;
use App\Models\HomeExperience;
use App\Models\RestaurantOccasion;
use App\Models\RestaurantPackage;
use App\Models\RestaurantSeating;
use App\Models\RestaurantSetting;
use App\Models\RestaurantTimeSlot;
use App\Models\SiteSetting;
use App\Models\SkybarArea;
use App\Models\SkybarOccasion;
use App\Models\SkybarSeatingOption;
use App\Models\SkybarSetting;
use Illuminate\Database\Seeder;

class HotelContentSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::query()->updateOrCreate(['id' => 1], [
            'hotel_name' => 'StayEasy',
            'address' => '',
            'phone' => '',
            'email' => '',
            'hero_image' => 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=2200&q=90',
            'story_image' => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=1400&q=85',
            'gathering_image' => 'https://images.unsplash.com/photo-1511795409834-ef04bbd61622?auto=format&fit=crop&w=1400&q=85',
        ]);

        $experiences = [
            [
                'number' => '01',
                'title' => 'A room for every kind of trip',
                'description' => 'Settle into a comfortable single or double room, or make yourself at home in a family suite.',
                'label' => 'Rooms & suites',
                'href' => '/rooms',
                'image' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=1100&q=85',
            ],
            [
                'number' => '02',
                'title' => 'A table worth gathering around',
                'description' => 'Make time for a relaxed meal, a special occasion, or a dinner shared with your favorite people.',
                'label' => 'Restaurant',
                'href' => '/restaurant',
                'image' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=1100&q=85',
            ],
            [
                'number' => '03',
                'title' => 'Bring everyone together',
                'description' => 'Find a welcoming setting for celebrations, meetings, and the moments that deserve a little more room.',
                'label' => 'Halls & events',
                'href' => '/halls',
                'image' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1100&q=85',
            ],
            [
                'number' => '04',
                'title' => 'Stay a little longer after sunset',
                'description' => 'Ease into the evening with a rooftop drink, a good conversation, and a view of the city lights.',
                'label' => 'Skybar',
                'href' => '/skybar',
                'image' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1100&q=85',
            ],
        ];

        foreach ($experiences as $index => $experience) {
            HomeExperience::query()->updateOrCreate(
                ['number' => $experience['number']],
                $experience + ['sort_order' => $index + 1],
            );
        }

        $gallery = [
            ['image' => 'https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=1200&q=85', 'alt' => 'Hotel pool and garden at dusk', 'layout' => 'large'],
            ['image' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=900&q=85', 'alt' => 'A comfortable hotel room', 'layout' => 'room'],
            ['image' => 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?auto=format&fit=crop&w=900&q=85', 'alt' => 'A restaurant table set for dinner', 'layout' => 'dining'],
            ['image' => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=900&q=85', 'alt' => 'A warmly lit hotel lounge', 'layout' => 'lounge'],
            ['image' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=900&q=85', 'alt' => 'A rooftop bar in the evening', 'layout' => 'skybar'],
        ];

        foreach ($gallery as $index => $image) {
            GalleryImage::query()->updateOrCreate(
                ['layout' => $image['layout']],
                $image + ['sort_order' => $index + 1],
            );
        }

        $attractions = [
            [
                'name' => 'Temple Heritage Site',
                'category' => 'Culture & history',
                'description' => 'Explore centuries of local craftsmanship, sacred architecture and peaceful courtyards.',
                'hours' => 'Daily · 7:00 AM – 5:30 PM',
                'distance' => '2.4 km',
                'travel_time' => '10 min by car',
                'image' => 'https://images.unsplash.com/photo-1603565816030-6b389eeb23cb?auto=format&fit=crop&w=1200&q=85',
                'map_query' => 'historic temple',
                'tip' => 'Dress modestly and bring water. Ask at the entrance about photography guidelines.',
            ],
            [
                'name' => 'Botanical Garden',
                'category' => 'Nature & outdoors',
                'description' => "Take an easy stroll beneath leafy canopies and pause by the garden's quiet ponds.",
                'hours' => 'Daily · 6:00 AM – 6:00 PM',
                'distance' => '3.1 km',
                'travel_time' => '12 min by car',
                'image' => 'https://images.unsplash.com/photo-1470252649378-9c29740c9fa8?auto=format&fit=crop&w=1200&q=85',
                'map_query' => 'botanical garden',
                'tip' => 'Go early for cooler weather and softer light. Comfortable walking shoes are a good idea.',
            ],
            [
                'name' => 'Old Town Market',
                'category' => 'Food & local life',
                'description' => 'Browse local produce, handmade goods and small eateries in a lively neighborhood market.',
                'hours' => 'Most days · 8:00 AM – 8:00 PM',
                'distance' => '1.8 km',
                'travel_time' => '8 min by car',
                'image' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=85',
                'map_query' => 'old town market',
                'tip' => 'Bring small cash and check opening days with the hotel team before you set out.',
            ],
            [
                'name' => 'Riverside Promenade',
                'category' => 'Scenic walks',
                'description' => 'Enjoy an unhurried walk by the water and find a spot to watch the sky change at dusk.',
                'hours' => 'Public walkway · open all day',
                'distance' => '4.6 km',
                'travel_time' => '15 min by car',
                'image' => 'https://images.unsplash.com/photo-1500375592092-40eb2168fd21?auto=format&fit=crop&w=1200&q=85',
                'map_query' => 'riverside promenade',
                'tip' => 'Sunset can be busy. Ask the concierge about quieter access points and return transport.',
            ],
        ];

        foreach ($attractions as $index => $attraction) {
            Attraction::query()->updateOrCreate(
                ['name' => $attraction['name']],
                $attraction + ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach (['Private guided tour', 'Shared group tour', 'Car and driver', 'Airport or attraction transfer', 'Walking tour', 'Other'] as $index => $activity) {
            ConciergeActivity::query()->updateOrCreate(
                ['name' => $activity],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        $venues = [
            ['name' => 'Grand Celebration Hall', 'slug' => 'grand-hall', 'description' => 'A light-filled ballroom for weddings and large celebrations.', 'capacity' => 260, 'hourly_rate' => 180, 'image' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=1200&q=85'],
            ['name' => 'Conference Hall', 'slug' => 'conference-hall', 'description' => 'A flexible setting for conferences, launches and company events.', 'capacity' => 140, 'hourly_rate' => 125, 'image' => 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=1200&q=85'],
            ['name' => 'Garden Meeting Room', 'slug' => 'meeting-room', 'description' => 'A private, comfortable room for focused meetings and workshops.', 'capacity' => 36, 'hourly_rate' => 65, 'image' => 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?auto=format&fit=crop&w=1200&q=85'],
        ];

        foreach ($venues as $index => $venue) {
            HallVenue::query()->updateOrCreate(
                ['slug' => $venue['slug']],
                $venue + ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach ([
            ['Projector and screen', 35],
            ['Sound system and microphones', 55],
            ['Stage and lectern', 70],
            ['Event lighting', 45],
        ] as $index => [$name, $price]) {
            HallEquipment::query()->updateOrCreate(
                ['name' => $name],
                ['price' => $price, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach ([
            ['No catering', 0],
            ['Coffee, tea and refreshments', 12],
            ['Set lunch menu', 28],
            ['Three-course dinner', 48],
        ] as $index => [$name, $price]) {
            HallCateringOption::query()->updateOrCreate(
                ['name' => $name],
                ['price_per_guest' => $price, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach ([
            ['Build my own', 0],
            ['Half-day meeting package', 95],
            ['Celebration setup package', 220],
        ] as $index => [$name, $price]) {
            HallPackage::query()->updateOrCreate(
                ['name' => $name],
                ['price' => $price, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        $hallOptions = [
            'event_type' => ['Wedding', 'Conference', 'Meeting', 'Birthday or celebration', 'Family gathering', 'Other'],
            'seating' => ['Banquet rounds', 'Theatre', 'Classroom', 'U-shape', 'Boardroom', 'Reception standing'],
        ];

        foreach ($hallOptions as $type => $names) {
            foreach ($names as $index => $name) {
                HallOption::query()->updateOrCreate(
                    ['type' => $type, 'name' => $name],
                    ['sort_order' => $index + 1, 'is_active' => true],
                );
            }
        }

        HallSetting::query()->updateOrCreate(['id' => 1], ['deposit_percent' => 25]);

        foreach (['11:30', '12:00', '12:30', '13:00', '13:30', '17:30', '18:00', '18:30', '19:00', '19:30', '20:00', '20:30'] as $index => $time) {
            RestaurantTimeSlot::query()->updateOrCreate(
                ['time' => $time],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach (['Everyday dining', 'Birthday', 'Anniversary', 'Business dinner', 'Family gathering', 'Other special occasion'] as $index => $name) {
            RestaurantOccasion::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach ([['no-preference', 'No preference'], ['indoor', 'Indoor'], ['outdoor', 'Outdoor']] as $index => [$value, $label]) {
            RestaurantSeating::query()->updateOrCreate(
                ['value' => $value],
                ['label' => $label, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach ([['none', 'No set menu or package'], ['set-menu', 'Ask me about a set menu'], ['celebration', 'Ask me about a celebration package'], ['business', 'Ask me about a business dining package']] as $index => [$value, $label]) {
            RestaurantPackage::query()->updateOrCreate(
                ['value' => $value],
                ['label' => $label, 'sort_order' => $index + 1, 'is_active' => true],
            );
        }

        RestaurantSetting::query()->updateOrCreate(['id' => 1], ['party_limit' => 12]);

        foreach ([
            ['name' => 'Skyline terrace table', 'style' => 'Outdoor', 'capacity' => 8, 'minimum_spend' => 120, 'deposit' => 0, 'image' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Lounge table', 'style' => 'Indoor', 'capacity' => 8, 'minimum_spend' => 80, 'deposit' => 0, 'image' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'VIP lounge', 'style' => 'Indoor · private', 'capacity' => 14, 'minimum_spend' => 350, 'deposit' => 75, 'image' => 'https://images.unsplash.com/photo-1519167758481-83f550bb49b3?auto=format&fit=crop&w=900&q=80'],
            ['name' => 'Skyline view booth', 'style' => 'Outdoor · covered', 'capacity' => 6, 'minimum_spend' => 180, 'deposit' => 30, 'image' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=900&q=80'],
        ] as $index => $area) {
            SkybarArea::query()->updateOrCreate(
                ['name' => $area['name']],
                $area + ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach (['Just a night out', 'Birthday', 'Anniversary', 'Proposal', 'Business gathering', 'Other celebration'] as $index => $name) {
            SkybarOccasion::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        foreach (['Indoor', 'Outdoor', 'Skyline view', 'No preference'] as $index => $name) {
            SkybarSeatingOption::query()->updateOrCreate(
                ['name' => $name],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }

        SkybarSetting::query()->updateOrCreate(['id' => 1], [
            'opening_time' => '16:00',
            'closing_time' => '23:00',
        ]);
    }
}
