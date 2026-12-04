<?php

namespace App\Http\Controllers\Api;

use App\Models\ClassTeacherAssignment;
use App\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeachingAssignmentController
{
    public function index(Request $request, int $school): JsonResponse
    {
        if ($request->has('staff_id')) {
            $data = $request->validate([
                'session_id' => ['required', 'integer', 'min:1'], 'staff_id' => ['required', 'integer', 'min:1'],
                'grade_id' => ['prohibited'], 'section_id' => ['prohibited'],
            ]);
            return $this->byTeacher($school, $data);
        }

        $data = $request->validate($this->sectionRules());
        return $this->register($this->classScope($school, $data));
    }

    public function update(Request $request, int $school): JsonResponse
    {
        $data = $request->validate($this->sectionRules() + [
            'assignments' => ['sometimes', 'array', 'list'],
            'assignments.*' => ['required', 'array:subject_id,staff_id'],
            'assignments.*.subject_id' => ['required', 'integer', 'min:1', 'distinct'],
            'assignments.*.staff_id' => ['present', 'nullable', 'integer', 'min:1'],
            'class_teacher_staff_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);
        $rows = $data['assignments'] ?? [];
        $classTeacher = array_key_exists('class_teacher_staff_id', $data);
        $this->require($rows !== [] || $classTeacher, 'assignments', 'Submit at least one subject or a class teacher change.');

        return DB::transaction(function () use ($school, $data, $rows, $classTeacher): JsonResponse {
            $scope = $this->classScope($school, $data, lock: true);
            $links = $this->subjects($scope)->lockForUpdate()->pluck('subject_id');
            foreach ($rows as $index => $row) {
                $this->require($links->contains((int) $row['subject_id']), "assignments.{$index}.subject_id", 'Choose a subject linked to this grade.');
                $this->assign(TeachingAssignment::query(), $scope + ['subject_id' => $row['subject_id']], $row['staff_id'], "assignments.{$index}.staff_id");
            }
            if ($classTeacher) {
                $this->assign(ClassTeacherAssignment::query(), $scope, $data['class_teacher_staff_id'], 'class_teacher_staff_id');
            }

            return $this->register($scope);
        }, 3);
    }

    private function sectionRules(): array
    {
        return array_fill_keys(['session_id', 'grade_id', 'section_id'], ['required', 'integer', 'min:1']);
    }

    private function classScope(int $school, array $data, bool $lock = false): array
    {
        foreach (['session_id' => 'school_sessions', 'grade_id' => 'grades', 'section_id' => 'sections'] as $key => $table) {
            $query = DB::table($table)->where('school_id', $school)->where('id', $data[$key])->where('status', 'active');
            $this->require((bool) $query->when($lock, fn ($row) => $row->lockForUpdate())->first(['id']), $key, 'Choose an active record in this branch.');
        }
        $pair = array_intersect_key($data, array_flip(['grade_id', 'section_id'])) + ['school_id' => $school];
        $query = DB::table('grade_section')->where($pair);
        $this->require((bool) $query->when($lock, fn ($row) => $row->lockForUpdate())->first(['grade_id']), 'section_id', 'Choose a section linked to this grade.');

        return $pair + ['school_session_id' => $data['session_id']];
    }

    private function subjects(array $scope)
    {
        return DB::table('grade_subject')->where('grade_subject.school_id', $scope['school_id'])->where('grade_subject.grade_id', $scope['grade_id']);
    }

    private function assign(Builder $query, array $scope, ?int $staff, string $field): void
    {
        $record = $query->where($scope)->lockForUpdate()->first();
        if ($staff === null) {
            $record?->delete();
            return;
        }
        if ($record && (int) $record->staff_id === $staff) {
            return;
        }
        $eligible = DB::table('staff')->where('school_id', $scope['school_id'])->where('id', $staff)
            ->where('status', 'active')->whereNull('deleted_at')->lockForUpdate()->first(['id']);
        $this->require((bool) $eligible, $field, 'Choose an active staff member in this branch.');
        if ($record) {
            $record->update(['staff_id' => $staff]);
        } else {
            $query->create($scope + ['staff_id' => $staff]);
        }
    }

    private function register(array $scope): JsonResponse
    {
        $staff = DB::table('staff')->leftJoin('designations', 'designations.id', '=', 'staff.designation_id')
            ->where('staff.school_id', $scope['school_id'])->orderBy('staff.last_name')->orderBy('staff.first_name')->orderBy('staff.id')
            ->get(['staff.id', 'staff.staff_no', 'staff.first_name', 'staff.last_name', 'staff.status', 'staff.deleted_at', 'designations.title as designation_title'])
            ->keyBy('id')->map(fn ($person) => [
                'id' => $person->id, 'staff_no' => $person->staff_no, 'full_name' => trim($person->first_name.' '.$person->last_name),
                'staff_status' => $person->deleted_at ? 'inactive' : $person->status, 'designation_title' => $person->designation_title,
            ]);
        $assigned = TeachingAssignment::query()->where($scope)->pluck('staff_id', 'subject_id');
        $classTeacher = ClassTeacherAssignment::query()->where($scope)->value('staff_id');
        $subjects = $this->subjects($scope)->join('subjects', 'subjects.id', '=', 'grade_subject.subject_id')
            ->orderBy('subjects.title')->orderBy('subjects.id')->get(['subjects.id', 'subjects.title'])
            ->map(fn ($subject) => ['id' => $subject->id, 'title' => $subject->title, 'staff' => $staff->get($assigned->get($subject->id))]);

        return response()->json([
            'subjects' => $subjects, 'class_teacher' => $staff->get($classTeacher),
            'teachers' => $staff->where('staff_status', 'active')->values(),
        ]);
    }

    private function byTeacher(int $school, array $data): JsonResponse
    {
        $this->require(DB::table('school_sessions')->where('school_id', $school)->where('id', $data['session_id'])->where('status', 'active')->exists(), 'session_id', 'Choose an active session in this branch.');
        $this->require(DB::table('staff')->where('school_id', $school)->where('id', $data['staff_id'])->exists(), 'staff_id', 'Choose a staff member in this branch.');
        $scope = ['school_id' => $school, 'school_session_id' => $data['session_id'], 'staff_id' => $data['staff_id']];
        $classes = $this->teacherRows('class_teacher_assignments', $scope)
            ->get(['grade_id', 'section_id', 'grades.title as grade', 'sections.title as section']);
        $classKeys = $classes->keyBy(fn ($row) => "{$row->grade_id}:{$row->section_id}");
        $assignments = $this->teacherRows('teaching_assignments', $scope)->join('subjects', 'subjects.id', '=', 'assignment.subject_id')
            ->orderBy('subjects.title')->get(['grade_id', 'section_id', 'subject_id', 'grades.title as grade', 'sections.title as section', 'subjects.title as subject'])
            ->map(fn ($row) => (array) $row + ['is_class_teacher' => $classKeys->has("{$row->grade_id}:{$row->section_id}")]);

        return response()->json(['assignments' => $assignments, 'classes' => $classes]);
    }

    private function teacherRows(string $table, array $scope)
    {
        return DB::table($table.' as assignment')->join('grades', 'grades.id', '=', 'assignment.grade_id')
            ->join('sections', 'sections.id', '=', 'assignment.section_id')
            ->where('assignment.school_id', $scope['school_id'])->where('assignment.school_session_id', $scope['school_session_id'])
            ->where('assignment.staff_id', $scope['staff_id'])->orderBy('grades.title')->orderBy('sections.title');
    }

    private function require(bool $valid, string $field, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }
}
