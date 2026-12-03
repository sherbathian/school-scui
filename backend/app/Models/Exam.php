<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = ['school_id', 'school_session_id', 'name', 'starts_on', 'ends_on', 'archived_at', 'created_by_user_id'];

    public function subjects(): HasMany
    {
        return $this->hasMany(ExamSubject::class)->orderBy('grade_id')->orderBy('subject_id');
    }
}
