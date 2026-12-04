<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeacherExamMarkAccess
{
    public const REQUEST_ATTRIBUTE = 'teacherExamMarks';

    public function choices(User $teacher, int $school): Collection
    {
        return DB::table('teaching_assignments')->where('school_id', $school)
            ->whereIn('staff_id', $this->staff($teacher, $school)->select('id'))
            ->get(['grade_id', 'section_id', 'subject_id', 'school_session_id']);
    }

    public function authorize(User $teacher, Exam $exam, array $selection, bool $writing): void
    {
        $school = $exam->school_id;
        $staff = $this->staff($teacher, $school)->when($writing, fn ($query) => $query->lockForUpdate())->first(['id']);
        abort_unless($staff, 403);

        $assignment = DB::table('teaching_assignments')->where([
            'school_id' => $school, 'school_session_id' => $exam->school_session_id, 'staff_id' => $staff->id,
        ] + $selection)->when($writing, fn ($query) => $query->lockForUpdate())->first(['id']);
        abort_unless($assignment, 403, 'You are not assigned to this subject and section.');
    }

    private function staff(User $teacher, int $school): Builder
    {
        return DB::table('staff')->where(['school_id' => $school, 'user_id' => $teacher->id, 'status' => 'active'])
            ->whereNull('deleted_at');
    }
}
