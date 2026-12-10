<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['opening_time', 'closing_time'])]
class SkybarSetting extends Model {}
