<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    protected $fillable = ['school_id', 'school_session_id', 'grade_id', 'section_id', 'staff_id', 'subject_id'];
}
