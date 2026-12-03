<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamSubject extends Model
{
    public $timestamps = false;

    protected $fillable = ['school_id', 'grade_id', 'subject_id', 'max_marks'];

    protected $casts = ['max_marks' => 'integer'];

    public function marks(): HasMany
    {
        return $this->hasMany(ExamMark::class);
    }
}
