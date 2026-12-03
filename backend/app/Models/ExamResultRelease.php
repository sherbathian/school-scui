<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamResultRelease extends Model
{
    public const LOCKED_MESSAGE = 'Released results are locked. Withdraw the release to correct marks.';

    protected $fillable = [
        'school_id', 'exam_id', 'grade_id', 'section_id', 'version', 'released_at', 'released_by_user_id',
        'withdrawn_at', 'withdrawn_by_user_id', 'withdraw_reason', 'results_hash', 'student_ids',
        'student_count', 'subject_count', 'scale',
    ];

    protected $casts = ['released_at' => 'datetime', 'withdrawn_at' => 'datetime', 'student_ids' => 'array', 'scale' => 'array'];

    public static function forExam(int $school, int $exam): Builder
    {
        return self::query()->where('school_id', $school)->where('exam_id', $exam);
    }

    public static function activeForSection(int $school, int $exam, array $selection): ?self
    {
        return self::forExam($school, $exam)->where([
            'grade_id' => $selection['grade_id'], 'section_id' => $selection['section_id'],
        ])->whereNull('withdrawn_at')->first();
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by_user_id');
    }

    public function withdrawnBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'withdrawn_by_user_id');
    }
}
