<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'price_per_guest', 'sort_order', 'is_active'])]
class HallCateringOption extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price_per_guest' => 'decimal:2',
        ];
    }
}
