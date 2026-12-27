<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'property_owner_id', 'reference', 'guest_name', 'email', 'phone', 'reservation_date', 'reservation_time', 'guests', 'table_size', 'occasion', 'seating', 'package_request', 'dietary_notes', 'special_requests', 'status', 'approved_by_admin_id', 'approved_at', 'declined_by_admin_id', 'decline_reason', 'declined_at', 'cancelled_by_admin_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason'])]
class RestaurantReservation extends Model
{
    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
        ];
    }

    public function propertyOwner(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'property_owner_id');
    }
}
