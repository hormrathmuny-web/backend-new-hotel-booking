<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'style', 'capacity', 'minimum_spend', 'deposit', 'image', 'sort_order', 'is_active'])]
class SkybarArea extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'minimum_spend' => 'decimal:2',
            'deposit' => 'decimal:2',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(SkybarReservation::class);
    }
}
