<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSubject extends Model
{
    public $timestamps = false;

    protected $fillable = ['school_id', 'grade_id', 'subject_id', 'max_marks'];

    protected $casts = ['max_marks' => 'integer'];
}
