<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'max:80'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $activities = ActivityLog::query()
            ->with(['user:id,name,email', 'admin:id,name,email'])
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('activity_type', $type))
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('created_at', $date))
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('activity_type', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('admin', fn ($adminQuery) => $adminQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(50);

        return response()->json(['data' => $activities]);
    }

    public function customers(Request $request): JsonResponse
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $customers = User::query()
            ->where('is_admin', false)
            ->whereNotIn('email', Admin::query()->select('email'))
            ->withCount('bookings')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query
                ->where(fn ($query) => $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")))
            ->latest()
            ->paginate(50, ['id', 'name', 'email', 'is_active', 'created_at']);

        return response()->json(['data' => $customers]);
    }

    public function updateCustomer(Request $request, User $customer): JsonResponse
    {
        abort_if($customer->is_admin || Admin::query()->where('email', $customer->email)->exists(), 403);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($customer->id), Rule::unique('admins', 'email')],
            'isActive' => ['sometimes', 'required', 'boolean'],
        ]);

        $customer->fill(array_filter([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'is_active' => array_key_exists('isActive', $data) ? $data['isActive'] : null,
        ], fn ($value) => $value !== null));
        $customer->save();

        if (array_key_exists('isActive', $data)) {
            if (! $customer->is_active) {
                $customer->apiTokens()->delete();
            }
            ActivityLogger::record($request->user(), $customer->is_active ? 'customer.activated' : 'customer.deactivated',
                $customer->is_active ? 'Customer account activated.' : 'Customer account deactivated.', 'user', $customer->id);
        } else {
            ActivityLogger::record($request->user(), 'customer.updated', 'Customer profile updated by an administrator.', 'user', $customer->id);
        }

        return response()->json(['data' => [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'isActive' => (bool) $customer->is_active,
            'is_active' => (bool) $customer->is_active,
            'createdAt' => $customer->created_at?->toIso8601String(),
            'bookingsCount' => $customer->bookings()->count(),
            'bookings_count' => $customer->bookings()->count(),
        ]]);
    }
}
