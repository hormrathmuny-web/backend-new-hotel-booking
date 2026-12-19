<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reference', 'guest_name', 'email', 'phone', 'skybar_area_id', 'area_name', 'seating', 'reservation_date', 'reservation_time', 'guests', 'occasion', 'requests', 'minimum_spend', 'deposit', 'status'])]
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
}
