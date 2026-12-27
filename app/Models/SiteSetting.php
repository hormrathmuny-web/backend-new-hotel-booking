<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['hotel_name', 'address', 'phone', 'email', 'hero_image', 'story_image', 'gathering_image', 'attractions_hero_image'])]
class SiteSetting extends Model {}
