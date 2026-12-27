<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PropertyOwnerController extends Controller
{
    private const SERVICES = ['rooms', 'restaurant', 'hall', 'skybar'];

    public function index(): JsonResponse
    {
        $owners = Admin::query()->where('role', 'property_owner')->with('services')->orderBy('name')->get();

        return response()->json(['data' => $owners->map(fn (Admin $owner): array => $this->present($owner))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:12', 'max:255'],
            'isActive' => ['sometimes', 'boolean'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['required', Rule::in(self::SERVICES)],
        ]);

        $owner = DB::transaction(function () use ($data): Admin {
            $owner = Admin::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'property_owner',
                'is_active' => $data['isActive'] ?? true,
            ]);
            $owner->services()->createMany(collect($data['services'])->unique()->map(fn (string $service): array => ['service_type' => $service])->all());

            return $owner->load('services');
        });

        return response()->json(['data' => $this->present($owner)], 201);
    }

    public function update(Request $request, Admin $propertyOwner): JsonResponse
    {
        abort_unless($propertyOwner->role === 'property_owner', 404);
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($propertyOwner->id)],
            'password' => ['sometimes', 'required', 'string', 'min:12', 'max:255'],
            'isActive' => ['sometimes', 'boolean'],
            'services' => ['sometimes', 'array', 'min:1'],
            'services.*' => ['required', Rule::in(self::SERVICES)],
        ]);

        $propertyOwner = DB::transaction(function () use ($propertyOwner, $data): Admin {
            $updates = collect($data)->only(['name', 'email'])->all();
            if (array_key_exists('isActive', $data)) {
                $updates['is_active'] = $data['isActive'];
            }
            if (isset($data['password'])) {
                $updates['password'] = Hash::make($data['password']);
            }
            $propertyOwner->update($updates);
            if (array_key_exists('services', $data)) {
                $propertyOwner->services()->delete();
                $propertyOwner->services()->createMany(collect($data['services'])->unique()->map(fn (string $service): array => ['service_type' => $service])->all());
            }

            return $propertyOwner->fresh()->load('services');
        });

        return response()->json(['data' => $this->present($propertyOwner)]);
    }

    private function present(Admin $owner): array
    {
        return [
            'id' => $owner->id,
            'name' => $owner->name,
            'email' => $owner->email,
            'isActive' => (bool) $owner->is_active,
            'services' => $owner->services->pluck('service_type')->values(),
        ];
    }
}
