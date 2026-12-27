<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'property_owner_id', 'reference', 'request_type', 'status', 'guest_name', 'email', 'phone', 'hall_venue_id', 'venue_name', 'event_type', 'event_date', 'start_time', 'duration_hours', 'guests', 'seating', 'hall_catering_option_id', 'catering_name', 'hall_package_id', 'package_name', 'estimate_total', 'estimate_deposit', 'notes', 'approved_by_admin_id', 'approved_at', 'declined_by_admin_id', 'decline_reason', 'declined_at', 'cancelled_by_admin_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason'])]
class HallRequest extends Model
{
    protected function casts(): array
    {
        return [
            'event_date' => 'date:Y-m-d',
            'estimate_total' => 'decimal:2',
            'estimate_deposit' => 'decimal:2',
        ];
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(HallVenue::class, 'hall_venue_id');
    }

    public function propertyOwner(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'property_owner_id');
    }

    public function catering(): BelongsTo
    {
        return $this->belongsTo(HallCateringOption::class, 'hall_catering_option_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(HallPackage::class, 'hall_package_id');
    }

    public function equipmentSelection(): HasMany
    {
        return $this->hasMany(HallRequestEquipment::class);
    }
}
