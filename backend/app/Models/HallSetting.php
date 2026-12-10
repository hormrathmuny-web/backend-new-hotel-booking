<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['deposit_percent'])]
class HallSetting extends Model
{
    protected function casts(): array
    {
        return [
            'deposit_percent' => 'decimal:2',
        ];
    }
}
