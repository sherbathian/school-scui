<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetablePeriod extends Model
{
    protected $fillable = ['school_id', 'position', 'name', 'starts_at', 'ends_at', 'is_break'];

    protected $casts = ['is_break' => 'boolean'];

    public function inUse(): bool
    {
        return TimetableSlot::where('school_id', $this->school_id)->where('timetable_period_id', $this->id)->exists();
    }
}
