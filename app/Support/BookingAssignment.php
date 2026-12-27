<?php

namespace App\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\DB;

class BookingAssignment
{
    public static function nextOwnerId(string $serviceType): ?int
    {
        DB::table('booking_assignment_cursors')->insertOrIgnore([
            'service_type' => $serviceType,
            'last_admin_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $cursor = DB::table('booking_assignment_cursors')->where('service_type', $serviceType)->lockForUpdate()->first();
        $ownerIds = Admin::query()->where('role', 'property_owner')->where('is_active', true)
            ->whereHas('services', fn ($query) => $query->where('service_type', $serviceType))
            ->orderBy('id')->pluck('id');

        if ($ownerIds->isEmpty()) {
            return null;
        }

        $nextOwnerId = $ownerIds->first(fn (int $id): bool => $id > (int) ($cursor->last_admin_id ?? 0)) ?? $ownerIds->first();
        DB::table('booking_assignment_cursors')->where('service_type', $serviceType)->update([
            'last_admin_id' => $nextOwnerId,
            'updated_at' => now(),
        ]);

        return $nextOwnerId;
    }
}
