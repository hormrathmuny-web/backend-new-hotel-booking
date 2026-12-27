<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'capacity', 'hourly_rate', 'image', 'sort_order', 'is_active'])]
class HallVenue extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hourly_rate' => 'decimal:2',
        ];
    }

    public function requests(): HasMany
    {
        return $this->hasMany(HallRequest::class);
    }
}
