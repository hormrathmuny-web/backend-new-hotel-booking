<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['number', 'title', 'description', 'label', 'href', 'image', 'sort_order'])]
class HomeExperience extends Model {}
