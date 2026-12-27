<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomType;
use App\Support\Media;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RoomTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $roomTypes = RoomType::query()
            ->withCount('rooms')
            ->orderBy('name')
            ->get()
            ->map(fn (RoomType $roomType): array => $this->present($roomType));

        return response()->json(['data' => $roomTypes]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateRoom($request, true);

        $thumbnail = Uploads::store($request->file('thumbnail'), 'room-types');
        $photos = $this->storePhotos($request);
        if ($photos === []) {
            $photos = [$thumbnail];
        }

        $roomType = DB::transaction(function () use ($data, $thumbnail, $photos): RoomType {
            $roomType = RoomType::create([
                'thumbnail' => $thumbnail,
                'price' => $data['price'],
                'name' => $data['name'],
                'star' => $data['star'],
                'accessories' => $data['accessories'] ?? [],
                'description' => $data['description'] ?? null,
                'size' => $data['size'] ?? null,
                'max_adults' => $data['max_adults'],
                'max_children' => $data['max_children'],
                'photos' => $photos,
            ]);

            for ($number = 1; $number <= $data['inventory']; $number++) {
                Room::create([
                    'room_type_id' => $roomType->id,
                    'title' => $data['name'].' '.$number,
                    'floor' => $data['floor'] ?? 'Ground Floor',
                ]);
            }

            return $roomType;
        });

        return response()->json(['data' => $this->present($roomType->loadCount('rooms'))], 201);
    }

    public function update(Request $request, RoomType $roomType): JsonResponse
    {
        $data = $this->validateRoom($request, false);
        $oldThumbnail = $roomType->thumbnail;
        $oldPhotos = $roomType->photos ?? [];

        $thumbnail = $oldThumbnail;
        if ($request->hasFile('thumbnail')) {
            $thumbnail = Uploads::store($request->file('thumbnail'), 'room-types');
        }

        $keepPhotos = $roomType->photos ?? [$oldThumbnail];
        $removePhotos = $data['remove_photos'] ?? [];
        $keepPhotos = array_values(array_filter(
            $keepPhotos,
            fn (string $path): bool => ! in_array($path, $removePhotos, true),
        ));
        $keepPhotos = array_values(array_map(
            fn (string $path): string => $path === $oldThumbnail ? $thumbnail : $path,
            $keepPhotos,
        ));
        $keepPhotos = array_merge($keepPhotos, $this->storePhotos($request));
        if ($keepPhotos === []) {
            $keepPhotos = [$thumbnail];
        }
        $keepPhotos = array_values(array_unique($keepPhotos));

        DB::transaction(function () use ($data, $roomType, $thumbnail, $keepPhotos): void {
            $roomType->update([
                'thumbnail' => $thumbnail,
                'price' => $data['price'],
                'name' => $data['name'],
                'star' => $data['star'],
                'accessories' => $data['accessories'] ?? [],
                'description' => $data['description'] ?? null,
                'size' => $data['size'] ?? null,
                'max_adults' => $data['max_adults'],
                'max_children' => $data['max_children'],
                'photos' => $keepPhotos,
            ]);

            $currentCount = $roomType->rooms()->count();
            if ($data['inventory'] > $currentCount) {
                for ($number = $currentCount + 1; $number <= $data['inventory']; $number++) {
                    Room::create([
                        'room_type_id' => $roomType->id,
                        'title' => $roomType->name.' '.$number,
                        'floor' => $data['floor'] ?? 'Ground Floor',
                    ]);
                }
            } elseif ($data['inventory'] < $currentCount) {
                $roomType->rooms()
                    ->orderByDesc('id')
                    ->limit($currentCount - $data['inventory'])
                    ->get()
                    ->each
                    ->delete();
            }
        });

        if ($request->hasFile('thumbnail') && $oldThumbnail !== $thumbnail) {
            Uploads::delete($oldThumbnail);
        }
        foreach (array_diff($oldPhotos, $keepPhotos) as $removedPhoto) {
            Uploads::delete($removedPhoto);
        }

        return response()->json(['data' => $this->present($roomType->fresh()->loadCount('rooms'))]);
    }

    public function destroy(RoomType $roomType): JsonResponse
    {
        $paths = array_merge([$roomType->thumbnail], $roomType->photos ?? []);

        DB::transaction(function () use ($roomType): void {
            $roomType->rooms()->delete();
            $roomType->delete();
        });

        foreach (array_unique($paths) as $path) {
            Uploads::delete($path);
        }

        return response()->json(['data' => ['message' => 'Room type deleted.']]);
    }

    private function validateRoom(Request $request, bool $creating): array
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'star' => ['required', 'integer', 'between:1,5'],
            'size' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'max_adults' => ['required', 'integer', 'between:1,20'],
            'max_children' => ['required', 'integer', 'between:0,20'],
            'inventory' => ['required', 'integer', 'between:1,50'],
            'floor' => ['nullable', 'string', 'max:100'],
            'accessories' => ['nullable', 'array'],
            'accessories.*' => ['string', 'max:100'],
            'thumbnail' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['string', 'max:255'],
        ]);

        return $validator->validate();
    }

    /** @return array<int, string> */
    private function storePhotos(Request $request): array
    {
        $photos = [];

        foreach ($request->file('photos', []) as $file) {
            $photos[] = Uploads::store($file, 'room-types');
        }

        return $photos;
    }

    private function present(RoomType $roomType): array
    {
        $photos = $roomType->photos ?: [$roomType->thumbnail];

        return [
            'id' => $roomType->id,
            'name' => $roomType->name,
            'type' => $roomType->name,
            'price' => (float) $roomType->price,
            'star' => (int) $roomType->star,
            'size' => $roomType->size,
            'description' => $roomType->description ?? '',
            'maxAdults' => (int) $roomType->max_adults,
            'maxChildren' => (int) $roomType->max_children,
            'amenities' => $roomType->accessories ?? [],
            'inventory' => (int) ($roomType->rooms_count ?? $roomType->rooms()->count()),
            'thumbnail' => Media::url($roomType->thumbnail),
            'thumbnailPath' => $roomType->thumbnail,
            'photos' => collect($photos)->map(fn (string $path): ?string => Media::url($path))->all(),
            'photoPaths' => $photos,
        ];
    }
}
