<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attraction;
use App\Support\Media;
use App\Support\Uploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttractionController extends Controller
{
    public function index(): JsonResponse
    {
        $attractions = Attraction::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Attraction $attraction): array => $this->present($attraction));

        return response()->json(['data' => $attractions]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateAttraction($request, true);
        $data['image'] = Uploads::store($request->file('image'), 'attractions');

        $attraction = Attraction::create($data);

        return response()->json(['data' => $this->present($attraction)], 201);
    }

    public function update(Request $request, Attraction $attraction): JsonResponse
    {
        $data = $this->validateAttraction($request, false);
        $oldImage = $attraction->image;

        if ($request->hasFile('image')) {
            $data['image'] = Uploads::store($request->file('image'), 'attractions');
        }

        $attraction->update($data);

        if (isset($data['image']) && $oldImage !== $data['image']) {
            Uploads::delete($oldImage);
        }

        return response()->json(['data' => $this->present($attraction->fresh())]);
    }

    public function destroy(Attraction $attraction): JsonResponse
    {
        $image = $attraction->image;
        $attraction->delete();
        Uploads::delete($image);

        return response()->json(['data' => ['message' => 'Attraction deleted.']]);
    }

    private function validateAttraction(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'hours' => ['required', 'string', 'max:255'],
            'distance' => ['required', 'string', 'max:50'],
            'travel_time' => ['required', 'string', 'max:50'],
            'map_query' => ['required', 'string', 'max:255'],
            'tip' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:4096'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    private function present(Attraction $attraction): array
    {
        return [
            'id' => $attraction->id,
            'name' => $attraction->name,
            'category' => $attraction->category,
            'description' => $attraction->description,
            'hours' => $attraction->hours,
            'distance' => $attraction->distance,
            'travelTime' => $attraction->travel_time,
            'mapQuery' => $attraction->map_query,
            'tip' => $attraction->tip,
            'sortOrder' => $attraction->sort_order,
            'isActive' => $attraction->is_active,
            'image' => Media::url($attraction->image),
            'imagePath' => $attraction->image,
        ];
    }
}
