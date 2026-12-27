<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Media;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class SiteController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'hotel_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255'],
            'hero_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'story_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'gathering_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'attractions_hero_image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'remove_hero_image' => ['nullable', 'boolean'],
            'remove_story_image' => ['nullable', 'boolean'],
            'remove_gathering_image' => ['nullable', 'boolean'],
            'remove_attractions_hero_image' => ['nullable', 'boolean'],
        ]);

        $settings = SiteSetting::query()->firstOrCreate([]);
        $oldImages = [];
        $newImages = [];

        foreach (['hero_image', 'story_image', 'gathering_image', 'attractions_hero_image'] as $field) {
            if ($request->hasFile($field)) {
                $newImages[] = $data[$field] = Uploads::store($request->file($field), 'site');
                if ($settings->{$field}) {
                    $oldImages[] = $settings->{$field};
                }
            } elseif ($request->boolean('remove_'.$field)) {
                if ($settings->{$field}) {
                    $oldImages[] = $settings->{$field};
                }
                $data[$field] = null;
            }
        }

        unset(
            $data['remove_hero_image'],
            $data['remove_story_image'],
            $data['remove_gathering_image'],
            $data['remove_attractions_hero_image'],
        );

        try {
            $settings->update($data);
        } catch (Throwable $error) {
            foreach ($newImages as $image) {
                Uploads::delete($image);
            }
            throw $error;
        }

        foreach (array_unique($oldImages) as $oldImage) {
            $stillReferenced = DB::table('site_settings')->where(function ($query) use ($oldImage): void {
                $query->where('hero_image', $oldImage)
                    ->orWhere('story_image', $oldImage)
                    ->orWhere('gathering_image', $oldImage)
                    ->orWhere('attractions_hero_image', $oldImage);
            })->exists() || DB::table('attractions')->where('image', $oldImage)->exists();

            if (! $stillReferenced) {
                Uploads::delete($oldImage);
            }
        }

        return response()->json([
            'data' => [
                'hotelName' => $settings->hotel_name,
                'address' => $settings->address,
                'phone' => $settings->phone,
                'email' => $settings->email,
                'heroImage' => Media::url($settings->hero_image),
                'storyImage' => Media::url($settings->story_image),
                'gatheringImage' => Media::url($settings->gathering_image),
                'attractionsHeroImage' => Media::url($settings->attractions_hero_image),
            ],
        ]);
    }
}
