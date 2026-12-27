<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'is_active', 'role'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function apiTokens(): HasMany
    {
        return $this->hasMany(AdminApiToken::class);
    }

    public function assignedBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'property_owner_id');
    }

    public function ownsService(string $serviceType): bool
    {
        return $this->role === 'property_owner'
            && $this->is_active
            && $this->services()->where('service_type', $serviceType)->exists();
    }

    public function services(): HasMany
    {
        return $this->hasMany(PropertyOwnerService::class, 'admin_id');
    }
}
