<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamMark extends Model
{
    protected $fillable = ['school_id', 'exam_subject_id', 'student_id', 'enrollment_id', 'marks', 'is_absent', 'marked_by_user_id'];

    protected $casts = ['marks' => 'decimal:2', 'is_absent' => 'boolean'];
}
