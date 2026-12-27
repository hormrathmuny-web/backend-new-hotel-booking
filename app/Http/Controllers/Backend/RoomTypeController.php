<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RoomTypeController extends Controller
{
    public function index()
    {
        $roomTypes = RoomType::get();

        return view('backend.room_types.index', [
            'roomTypes' => $roomTypes,
        ]);
    }

    public function create()
    {
        return view('backend.room_types.create');
    }

    public function store(Request $request)
    {
        // dd($request->all());

        // CHANGED: validate instead of $request->all()
        $data = $request->validate([
            'thumbnail' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'price' => 'required|numeric|min:0|max:1000000',
            'name' => 'required|string|max:255',
            'star' => 'required|integer|between:1,5',
            'accessories' => 'nullable|array',
            'accessories.*' => 'string|max:100',
            'description' => 'nullable|string|max:5000',
            'size' => 'nullable|string|max:50',
            'max_adults' => 'sometimes|integer|between:1,20',
            'max_children' => 'sometimes|integer|between:0,20',
            'photos' => 'sometimes|nullable|array',
            'photos.*' => 'string|max:255',

        ]);

        // ADDED: upload the image and save its path
        $data['thumbnail'] = $request->file('thumbnail')->store('room-types', 'public');

        // CHANGED: the selector already sends an array, so explode/array_reduce is removed
        $data['accessories'] = $data['accessories'] ?? [];

        RoomType::create($data);

        return redirect()->route('backend.room-types.index');

    }

    public function edit(RoomType $roomType)
    {
        return view('backend.room_types.edit', compact('roomType'));
    }

    public function update(Request $request, RoomType $roomType)
    {
        $data = $request->validate([
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'price' => 'required|numeric|min:0|max:1000000',
            'name' => 'required|string|max:255',
            'star' => 'required|integer|between:1,5',
            'accessories' => 'nullable|array',
            'accessories.*' => 'string|max:100',
            'description' => 'nullable|string|max:5000',
            'size' => 'nullable|string|max:50',
            'max_adults' => 'sometimes|integer|between:1,20',
            'max_children' => 'sometimes|integer|between:0,20',
            'photos' => 'sometimes|nullable|array',
            'photos.*' => 'string|max:255',
        ]);

        if ($request->hasFile('thumbnail')) {
            $oldThumbnail = $roomType->thumbnail;
            $data['thumbnail'] = $request->file('thumbnail')->store('room-types', 'public');
        }

        $data['accessories'] = $data['accessories'] ?? [];

        $roomType->update($data);

        if (isset($oldThumbnail) && $oldThumbnail) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        return redirect()->route('backend.room-types.index');
    }

    public function destroy(RoomType $roomType)
    {

        $roomType->delete();

        return redirect()->route('backend.room-types.index');
    }
}
