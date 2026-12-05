<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetablePeriod extends Model
{
    protected $fillable = ['school_id', 'position', 'name', 'starts_at', 'ends_at', 'is_break'];

    protected $casts = ['is_break' => 'boolean'];

    public function inUse(): bool
    {
        // R43-B will check the class timetable slots here.
        return false;
    }
}
