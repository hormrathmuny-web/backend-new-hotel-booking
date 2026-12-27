<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attraction;
use App\Models\ConciergeActivity;
use App\Models\SiteSetting;
use App\Support\Media;
use Illuminate\Http\JsonResponse;

class AttractionController extends Controller
{
    public function index(): JsonResponse
    {
        $attractions = Attraction::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Attraction $attraction): array => $this->present($attraction));

        $activities = ConciergeActivity::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name');

        $settings = SiteSetting::query()->first();
        $hotelMapQuery = trim(($settings?->hotel_name ?? 'StayEasy').' '.($settings?->address ?? ''));

        return response()->json([
            'data' => [
                'attractions' => $attractions,
                'activities' => $activities,
                'hotelMapQuery' => $hotelMapQuery,
                'heroImage' => Media::url($settings?->attractions_hero_image),
            ],
        ]);
    }

    public function present(Attraction $attraction): array
    {
        return [
            'id' => $attraction->id,
            'name' => $attraction->name,
            'category' => $attraction->category,
            'description' => $attraction->description,
            'hours' => $attraction->hours,
            'distance' => $attraction->distance,
            'travelTime' => $attraction->travel_time,
            'image' => Media::url($attraction->image),
            'mapQuery' => $attraction->map_query,
            'tip' => $attraction->tip,
        ];
    }
}
