<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['room_type_id', 'title', 'floor'])]
class Room extends Model
{
    use SoftDeletes;

    public function roomType()
    {
        return $this->belongsTo(RoomType::class);
    }
}
