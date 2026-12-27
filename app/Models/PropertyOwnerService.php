<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['admin_id', 'service_type'])]
class PropertyOwnerService extends Model
{
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
