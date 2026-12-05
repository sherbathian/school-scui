<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableSetting extends Model
{
    protected $fillable = ['school_id', 'school_days'];

    protected $casts = ['school_days' => 'array'];
}
