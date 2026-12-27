<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['admin_id', 'token_hash', 'expires_at'])]
#[Hidden(['token_hash'])]
class AdminApiToken extends Model
{
    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public static function findValid(string $plainTextToken): ?self
    {
        return self::query()
            ->with('admin')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }
}
