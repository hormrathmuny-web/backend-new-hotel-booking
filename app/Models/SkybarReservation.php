<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'property_owner_id', 'reference', 'guest_name', 'email', 'phone', 'skybar_area_id', 'area_name', 'seating', 'reservation_date', 'reservation_time', 'guests', 'occasion', 'requests', 'minimum_spend', 'deposit', 'status', 'approved_by_admin_id', 'approved_at', 'declined_by_admin_id', 'decline_reason', 'declined_at', 'cancelled_by_admin_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason'])]
class SkybarReservation extends Model
{
    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
            'minimum_spend' => 'decimal:2',
            'deposit' => 'decimal:2',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(SkybarArea::class, 'skybar_area_id');
    }

    public function propertyOwner(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'property_owner_id');
    }
}
