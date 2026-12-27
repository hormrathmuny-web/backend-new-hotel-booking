<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Models\HomeExperience;
use App\Models\SiteSetting;
use App\Support\Media;
use Illuminate\Http\JsonResponse;

class SiteController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = SiteSetting::query()->first();
        $experiences = HomeExperience::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomeExperience $experience): array => [
                'id' => $experience->id,
                'number' => $experience->number,
                'title' => $experience->title,
                'description' => $experience->description,
                'label' => $experience->label,
                'href' => $experience->href,
                'image' => Media::url($experience->image),
            ]);

        $gallery = GalleryImage::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (GalleryImage $image): array => [
                'id' => $image->id,
                'image' => Media::url($image->image),
                'alt' => $image->alt,
                'layout' => $image->layout,
            ]);

        return response()->json([
            'data' => [
                'settings' => $settings ? [
                    'hotelName' => $settings->hotel_name,
                    'address' => $settings->address,
                    'phone' => $settings->phone,
                    'email' => $settings->email,
                    'heroImage' => Media::url($settings->hero_image),
                    'storyImage' => Media::url($settings->story_image),
                    'gatheringImage' => Media::url($settings->gathering_image),
                    'attractionsHeroImage' => Media::url($settings->attractions_hero_image),
                ] : null,
                'experiences' => $experiences,
                'gallery' => $gallery,
            ],
        ]);
    }
}
