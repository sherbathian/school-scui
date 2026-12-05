<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimetableSlot extends Model
{
    protected $fillable = ['school_id', 'school_session_id', 'grade_id', 'section_id', 'subject_id', 'day', 'timetable_period_id'];
}
