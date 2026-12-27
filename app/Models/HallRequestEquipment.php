<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['hall_request_id', 'hall_equipment_id', 'equipment_name', 'price'])]
class HallRequestEquipment extends Model
{
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(HallRequest::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(HallEquipment::class);
    }
}
