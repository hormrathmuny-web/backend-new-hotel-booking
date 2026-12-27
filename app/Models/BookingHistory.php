<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['service_type', 'booking_id', 'reference', 'actor_user_id', 'actor_admin_id', 'actor_role', 'action', 'previous_status', 'new_status', 'description', 'metadata'])]
class BookingHistory extends Model
{
    protected $table = 'booking_history';

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }
}
