<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoomTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'checkIn' => ['nullable', 'date_format:Y-m-d'],
            'checkOut' => ['nullable', 'date_format:Y-m-d', 'after:checkIn'],
        ]);
        $types = RoomType::withCount('rooms')->get();
        $data = $types->map(fn (RoomType $type): array => $this->present($type, $validated));

        return response()->json(['data' => $data]);
    }

    public function show(RoomType $roomType): JsonResponse
    {
        $roomType->loadCount('rooms');

        return response()->json(['data' => $this->present($roomType)]);
    }

    /** @param array{checkIn?: string, checkOut?: string} $dates */
    private function present(RoomType $type, array $dates = []): array
    {
        $image = Media::url($type->thumbnail);

        $available = (int) $type->rooms_count;
        if (isset($dates['checkIn'], $dates['checkOut'])) {
            $reserved = $type->bookings()
                ->where('status', 'confirmed')
                ->whereDate('check_in', '<', $dates['checkOut'])
                ->whereDate('check_out', '>', $dates['checkIn'])
                ->count();
            $available = max(0, $available - $reserved);
        }

        return [
            'id' => $type->id,
            'type' => $type->name,
            'name' => $type->name,
            'price' => (float) $type->price,
            'inventory' => (int) $type->rooms_count,
            'available' => $available,
            'maxAdults' => (int) $type->max_adults,
            'maxChildren' => (int) $type->max_children,
            'size' => $type->size,
            'description' => $type->description ?? '',
            'image' => $image,
            'photos' => collect($type->photos ?: [$type->thumbnail])->map(fn (string $path): ?string => Media::url($path))->all(),
            'amenities' => $type->accessories ?? [],
        ];
    }
}
