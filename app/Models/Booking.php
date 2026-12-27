<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'property_owner_id', 'room_type_id', 'reference', 'guest_name', 'email', 'phone', 'check_in', 'check_out', 'adults', 'children', 'status', 'total', 'approved_by_admin_id', 'approved_at', 'declined_by_admin_id', 'decline_reason', 'declined_at', 'cancelled_by_admin_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason'])]
class Booking extends Model
{
    protected function casts(): array
    {
        return [
            'check_in' => 'date:Y-m-d',
            'check_out' => 'date:Y-m-d',
            'total' => 'decimal:2',
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function propertyOwner(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'property_owner_id');
    }
}
