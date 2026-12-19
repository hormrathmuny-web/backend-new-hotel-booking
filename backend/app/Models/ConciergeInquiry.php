<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reference', 'attraction_id', 'attraction_name', 'activity', 'preferred_date', 'guests', 'contact', 'guest_name', 'email', 'phone', 'notes', 'status'])]
class ConciergeInquiry extends Model
{
    protected function casts(): array
    {
        return [
            'preferred_date' => 'date:Y-m-d',
        ];
    }

    public function attraction(): BelongsTo
    {
        return $this->belongsTo(Attraction::class);
    }
}
