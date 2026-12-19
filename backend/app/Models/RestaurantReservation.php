<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reference', 'guest_name', 'email', 'phone', 'reservation_date', 'reservation_time', 'guests', 'table_size', 'occasion', 'seating', 'package_request', 'dietary_notes', 'special_requests', 'status'])]
class RestaurantReservation extends Model
{
    protected function casts(): array
    {
        return [
            'reservation_date' => 'date:Y-m-d',
        ];
    }
}
