<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamMark;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LengthException;

class ExamResultsPreview
{
    public function build(Exam $record, array $selection, ?int $student = null, ?int $limit = null, bool $lockRoster = false): array
    {
        $school = $record->school_id;
        $subjects = $record->subjects()->where('exam_subjects.grade_id', $selection['grade_id'])
            ->join('subjects', fn ($join) => $join->on('subjects.id', '=', 'exam_subjects.subject_id')
                ->on('subjects.school_id', '=', 'exam_subjects.school_id'))
            ->get(['exam_subjects.*', 'subjects.title as name']);
        abort_if($subjects->isEmpty(), 404);
        $students = $this->eligibleStudents($record, $school, $selection, $student, $lockRoster);
        if ($student !== null) {
            abort_unless($students->has($student), 404);
        }
        if ($limit !== null && $students->count() > $limit) {
            throw new LengthException("Section print is limited to $limit students. Print individual cards instead.");
        }
        $marks = ExamMark::query()->where('school_id', $school)->whereIn('exam_subject_id', $subjects->modelKeys())
            ->whereIn('student_id', $students->keys())->get()->groupBy('student_id');
        $rows = $students->map(function ($enrollment) use ($subjects, $marks) {
            $saved = $marks->get($enrollment->student_id, collect())->keyBy('exam_subject_id');
            $graded = $subjects->map(function ($subject) use ($saved) {
                $mark = $saved->get($subject->id);

                return ['subject_id' => $subject->subject_id, 'name' => $subject->name, 'max_marks' => $subject->max_marks,
                    'marks' => $mark?->marks] + CalculateExamGrade::subject($mark?->marks, $mark?->is_absent ?? false, $subject->max_marks);
            });

            return [
                'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id,
                'admission_number' => $enrollment->student->admission_number,
                'name' => trim($enrollment->student->first_name.' '.$enrollment->student->last_name),
            ] + ['subjects' => $graded, 'overall' => CalculateExamGrade::overall($graded)];
        });

        return ['students' => $rows->values(), 'preview' => true,
            'archived' => $record->archived_at !== null, 'scale' => CalculateExamGrade::legend()];
    }

    private function eligibleStudents(Exam $record, int $school, array $selection, ?int $student, bool $lockRoster): Collection
    {
        abort_unless(DB::table('grade_section')->where('school_id', $school)
            ->where('grade_id', $selection['grade_id'])->where('section_id', $selection['section_id'])->exists(), 404);
        $session = DB::table('school_sessions')->where('school_id', $school)->find($record->school_session_id);
        $year = substr($session->starts_on, 0, 4).'-'.substr($session->ends_on, 0, 4);
        $today = today()->toDateString();
        return Enrollment::query()->with('student:id,admission_number,first_name,last_name')
            ->where('school_id', $school)->where('grade_id', $selection['grade_id'])->where('section_id', $selection['section_id'])
            ->where('academic_year', $year)->where('enrolled_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today))
            ->when($student !== null, fn ($query) => $query->where('student_id', $student))
            ->orderBy('enrolled_on')->orderBy('id')->when($lockRoster, fn ($query) => $query->lockForUpdate())->get()->keyBy('student_id')->sortKeys();
    }
}
