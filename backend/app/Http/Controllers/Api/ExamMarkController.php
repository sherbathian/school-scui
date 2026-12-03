<?php

namespace App\Http\Controllers\Api;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Services\CalculateExamGrade;
use Illuminate\Support\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamMarkController
{
    public function index(Request $request, int $school, int $exam): JsonResponse
    {
        [$subject, $students, $marks] = $this->register($request, $school, $exam, false);

        $rows = $students->map(function ($enrollment) use ($marks, $subject) {
            $mark = $marks->get($enrollment->student_id);

            return $this->student($enrollment) + [
                'marks' => $mark?->marks, 'is_absent' => $mark?->is_absent ?? false,
                'updated_at' => $mark?->updated_at,
            ] + CalculateExamGrade::subject($mark?->marks, $mark?->is_absent ?? false, $subject->max_marks);
        });

        return response()->json(['data' => ['subject' => $subject, 'students' => $rows->values(),
            'preview' => true, 'scale' => CalculateExamGrade::legend()]]);
    }

    public function results(Request $request, int $school, int $exam): JsonResponse
    {
        $record = Exam::query()->where('school_id', $school)->findOrFail($exam);
        $selection = $request->validate([
            'grade_id' => ['required', 'integer', 'min:1'],
            'section_id' => ['required', 'integer', 'min:1'],
        ]);
        $subjects = $record->subjects()->where('exam_subjects.grade_id', $selection['grade_id'])
            ->join('subjects', fn ($join) => $join->on('subjects.id', '=', 'exam_subjects.subject_id')
                ->on('subjects.school_id', '=', 'exam_subjects.school_id'))
            ->get(['exam_subjects.*', 'subjects.title as name']);
        abort_if($subjects->isEmpty(), 404);
        $students = $this->eligibleStudents($record, $school, $selection, false);
        $marks = ExamMark::query()->where('school_id', $school)->whereIn('exam_subject_id', $subjects->modelKeys())
            ->whereIn('student_id', $students->keys())->get()->groupBy('student_id');
        $rows = $students->map(function ($enrollment) use ($subjects, $marks) {
            $saved = $marks->get($enrollment->student_id, collect())->keyBy('exam_subject_id');
            $graded = $subjects->map(function ($subject) use ($saved) {
                $mark = $saved->get($subject->id);

                return ['subject_id' => $subject->subject_id, 'name' => $subject->name, 'max_marks' => $subject->max_marks,
                    'marks' => $mark?->marks] + CalculateExamGrade::subject($mark?->marks, $mark?->is_absent ?? false, $subject->max_marks);
            });

            return $this->student($enrollment) + ['subjects' => $graded, 'overall' => CalculateExamGrade::overall($graded)];
        });

        return response()->json(['data' => ['students' => $rows->values(), 'preview' => true,
            'archived' => $record->archived_at !== null, 'scale' => CalculateExamGrade::legend()]]);
    }

    private function student(Enrollment $enrollment): array
    {
        return [
            'student_id' => $enrollment->student_id, 'enrollment_id' => $enrollment->id,
            'admission_number' => $enrollment->student->admission_number,
            'name' => trim($enrollment->student->first_name.' '.$enrollment->student->last_name),
        ];
    }

    public function update(Request $request, int $school, int $exam): Response
    {
        DB::transaction(function () use ($request, $school, $exam): void {
            [$subject, $students, $marks] = $this->register($request, $school, $exam, true);
            $rows = $request->validate([
                'records' => ['present', 'array', 'list'],
                'records.*' => ['required', 'array:student_id,enrollment_id,marks,is_absent'],
                'records.*.student_id' => ['required', 'integer', 'distinct'],
                'records.*.enrollment_id' => ['required', 'integer'],
                'records.*.marks' => ['present', 'nullable', 'numeric', 'regex:/^\d+(?:\.\d{1,2})?$/', 'max:'.$subject->max_marks],
                'records.*.is_absent' => ['required', 'boolean'],
            ])['records'];
            if (count($rows) !== $students->count()) {
                throw ValidationException::withMessages(['records' => 'The eligible students changed. Reload the register.']);
            }
            foreach ($rows as $index => $row) {
                $student = $students->get($row['student_id']);
                if (! $student || $student->id !== (int) $row['enrollment_id']) {
                    throw ValidationException::withMessages(["records.$index.enrollment_id" => 'This enrollment is no longer eligible. Reload the register.']);
                }
                if ($row['is_absent'] && $row['marks'] !== null) {
                    throw ValidationException::withMessages(["records.$index.marks" => 'An absent student cannot have marks.']);
                }
                $mark = $marks->get($student->student_id);
                if (! $row['is_absent'] && $row['marks'] === null) {
                    $mark?->delete();
                    continue;
                }
                $mark ??= new ExamMark(['school_id' => $school, 'exam_subject_id' => $subject->id, 'student_id' => $student->student_id]);
                $mark->fill([
                    'enrollment_id' => $student->id, 'is_absent' => (bool) $row['is_absent'],
                    'marks' => $row['marks'] === null ? null : number_format((float) $row['marks'], 2, '.', ''),
                ]);
                if ($mark->isDirty()) {
                    $mark->marked_by_user_id = $request->user()->id;
                    $mark->save();
                }
            }
        }, 3);

        return response()->noContent();
    }

    private function register(Request $request, int $school, int $exam, bool $writing): array
    {
        $record = Exam::query()->where('school_id', $school)->when($writing, fn ($query) => $query->lockForUpdate())->findOrFail($exam);
        abort_if($record->archived_at !== null, 409, 'Archived exams cannot open a marks register.');
        $selection = $request->validate([
            'grade_id' => ['required', 'integer', 'min:1'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'section_id' => ['required', 'integer', 'min:1'],
        ]);
        $subject = $record->subjects()->where('grade_id', $selection['grade_id'])
            ->where('subject_id', $selection['subject_id'])->when($writing, fn ($query) => $query->lockForUpdate())->firstOrFail();
        $students = $this->eligibleStudents($record, $school, $selection, $writing);
        $marks = ExamMark::query()->where('school_id', $school)->where('exam_subject_id', $subject->id)
            ->whereIn('student_id', $students->keys())->when($writing, fn ($query) => $query->lockForUpdate())->get()->keyBy('student_id');

        return [$subject, $students, $marks];
    }

    private function eligibleStudents(Exam $record, int $school, array $selection, bool $writing): Collection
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
            ->orderBy('enrolled_on')->orderBy('id')->when($writing, fn ($query) => $query->lockForUpdate())->get()->keyBy('student_id')->sortKeys();
    }
}
