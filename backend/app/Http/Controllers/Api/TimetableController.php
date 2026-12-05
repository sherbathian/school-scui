<?php

namespace App\Http\Controllers\Api;

use App\Models\School;
use App\Models\TimetablePeriod;
use App\Models\TimetableSetting;
use App\Models\TimetableSlot;
use App\Services\TeacherTimetableAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimetableController
{
    public function index(Request $request, int $school): JsonResponse
    {
        $ownStaff = $request->attributes->get(TeacherTimetableAccess::STAFF_ATTRIBUTE);
        $byTeacher = $request->has('staff_id');
        $choicesOnly = ! $request->hasAny(['staff_id', 'grade_id', 'section_id']);
        $data = $request->validate($byTeacher || $choicesOnly ? [
            'session_id' => $this->idRules(),
            'staff_id' => $byTeacher ? $this->idRules() : ['prohibited'],
            'grade_id' => ['prohibited'], 'section_id' => ['prohibited'],
        ] : $this->classRules());
        $scope = $this->scope($school, $data);
        if ($byTeacher) {
            $this->require(DB::table('staff')->where('school_id', $school)->where('id', $data['staff_id'])
                ->where('status', 'active')->whereNull('deleted_at')->exists(), 'staff_id', 'Choose active staff in this branch.');
        }

        if ($ownStaff !== null) {
            $grid = $this->grid($scope, $ownStaff)->getData(true)['data'];
            unset($grid['subjects']);
            $grid['sessions'] = DB::table('school_sessions as session')->join('teaching_assignments as assignment', fn ($join) =>
                $join->on('assignment.school_id', '=', 'session.school_id')->on('assignment.school_session_id', '=', 'session.id'))
                ->where('session.school_id', $school)->where('session.status', 'active')->where('assignment.staff_id', $ownStaff)
                ->select('session.id', 'session.title', 'session.starts_on', 'session.is_current')->distinct()
                ->orderByDesc('session.starts_on')->get()->map(fn ($session) => ['id' => $session->id, 'title' => $session->title, 'is_current' => (bool) $session->is_current]);

            return response()->json(['data' => $grid]);
        }

        if ($choicesOnly) {
            return response()->json(['data' => ['staff_choices' => $this->staffChoices($scope)]]);
        }

        return $this->grid($scope, isset($data['staff_id']) ? (int) $data['staff_id'] : null);
    }

    public function update(Request $request, int $school): JsonResponse
    {
        $data = $request->validate($this->classRules() + [
            'staff_id' => ['prohibited'],
            'cells' => ['present', 'array', 'list', 'max:84'],
            'cells.*' => ['required', 'array:day,timetable_period_id,subject_id'],
            'cells.*.day' => ['required', 'integer', 'between:1,7'],
            'cells.*.timetable_period_id' => $this->idRules(),
            'cells.*.subject_id' => ['present', 'nullable', 'integer', 'min:1'],
        ]);
        return DB::transaction(function () use ($school, $data): JsonResponse {
            // Share the setup writer's lock order. Period rows serialize competing slot writes.
            School::query()->lockForUpdate()->findOrFail($school);
            $periods = TimetablePeriod::where('school_id', $school)
                ->whereIn('id', array_column($data['cells'], 'timetable_period_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $scope = $this->scope($school, $data);
            $days = $this->days($school);
            $teachers = $this->teachers($scope);
            $slots = $this->slots($scope);
            $class = $slots->filter(fn ($slot) => $this->sameClass($slot, $scope))->keyBy($this->cellKey(...));
            $other = $slots->reject(fn ($slot) => $this->sameClass($slot, $scope))->groupBy($this->cellKey(...));
            $seen = [];
            foreach ($data['cells'] as $i => $cell) {
                $key = "cells.$i";
                $id = $this->cellKey((object) $cell);
                $period = $periods->get($cell['timetable_period_id']);
                $this->require(! isset($seen[$id]), "$key.timetable_period_id", 'Submit each cell only once.');
                $seen[$id] = true;
                $this->require(in_array((int) $cell['day'], $days, true), "$key.day", 'Choose a school day.');
                $this->require($period && ! $period->is_break, "$key.timetable_period_id", 'Choose a teaching period in this branch.');
                $current = $class->get($id);
                if ($cell['subject_id'] === null) {
                    if ($current) {
                        TimetableSlot::whereKey($current->id)->delete();
                    }
                    continue;
                }
                $subject = (int) $cell['subject_id'];
                if ($current && (int) $current->subject_id === $subject) {
                    continue;
                }
                $this->require(DB::table('grade_subject')->where('school_id', $school)->where('grade_id', $scope['grade_id'])
                    ->where('subject_id', $subject)->exists(), "$key.subject_id", 'Choose a subject linked to this grade.');
                $teacher = $teachers->get($this->subjectKey((object) ($scope + ['subject_id' => $subject])));
                $this->require($teacher !== null, "$key.subject_id", 'No teacher assigned to this subject.');
                $clash = $other->get($id, collect())->first(fn ($slot) => $teachers->get($this->subjectKey($slot))?->id === $teacher->id);
                if ($clash) {
                    abort(409, "Teacher already assigned to $clash->class_title for $clash->subject_title at this time.");
                }
                TimetableSlot::updateOrCreate($scope + [
                    'day' => $cell['day'], 'timetable_period_id' => $period->id,
                ], ['subject_id' => $subject]);
            }

            return $this->grid($scope);
        }, 3);
    }

    private function grid(array $scope, ?int $staff = null): JsonResponse
    {
        $school = $scope['school_id'];
        $teachers = $this->teachers($scope);
        $slots = $this->slots($scope)->map(function ($slot) use ($teachers) {
            $teacher = $teachers->get($this->subjectKey($slot));
            $slot->teacher = $teacher ? ['id' => $teacher->id, 'name' => trim($teacher->first_name.' '.$teacher->last_name)] : null;
            $slot->no_teacher = $teacher === null;

            return $slot;
        });
        $counts = $slots->filter(fn ($slot) => $slot->teacher !== null)->countBy(fn ($slot) => $this->cellKey($slot).':'.$slot->teacher['id']);
        $selected = $staff === null ? $slots->filter(fn ($slot) => $this->sameClass($slot, $scope))
            : $slots->filter(fn ($slot) => ($slot->teacher['id'] ?? null) === $staff);
        $subjects = $staff === null ? DB::table('grade_subject')
            ->join('subjects', 'subjects.id', '=', 'grade_subject.subject_id')
            ->where('grade_subject.school_id', $school)->where('grade_subject.grade_id', $scope['grade_id'])
            ->orderBy('subjects.title')->get(['subjects.id', 'subjects.title'])
            ->map(function ($subject) use ($teachers, $scope) {
                $teacher = $teachers->get($this->subjectKey((object) ($scope + ['subject_id' => $subject->id])));

                return ['id' => $subject->id, 'title' => $subject->title,
                    'teacher' => $teacher ? ['id' => $teacher->id, 'name' => trim($teacher->first_name.' '.$teacher->last_name)] : null];
            }) : [];
        $periods = TimetablePeriod::where('school_id', $school)->orderBy('position')->get()->map(fn ($period) =>
            $period->only(['id', 'position', 'name', 'is_break']) + [
                'starts_at' => substr($period->starts_at, 0, 5), 'ends_at' => substr($period->ends_at, 0, 5),
            ]);

        return response()->json(['data' => [
            'school_days' => $this->days($school), 'periods' => $periods, 'subjects' => $subjects,
            'slots' => $selected->map(function ($slot) use ($counts) {
                $slot->conflict = $slot->teacher && $counts->get($this->cellKey($slot).':'.$slot->teacher['id'], 0) > 1;

                return $slot;
            })->values(),
        ]]);
    }

    private function staffChoices(array $scope): Collection
    {
        return $this->teachers($scope)->unique('id')->sortBy([['last_name', 'asc'], ['first_name', 'asc'], ['id', 'asc']])
            ->map(fn ($staff) => ['id' => $staff->id, 'name' => trim($staff->first_name.' '.$staff->last_name)])->values();
    }

    private function teachers(array $scope): Collection
    {
        return DB::table('teaching_assignments as assignment')->join('staff', fn ($join) =>
            $join->on('staff.id', '=', 'assignment.staff_id')->on('staff.school_id', '=', 'assignment.school_id'))
            ->where('assignment.school_id', $scope['school_id'])->where('school_session_id', $scope['school_session_id'])
            ->where('staff.status', 'active')->whereNull('staff.deleted_at')
            ->get(['assignment.grade_id', 'assignment.section_id', 'assignment.subject_id', 'staff.id', 'staff.first_name', 'staff.last_name'])
            ->keyBy($this->subjectKey(...));
    }

    private function slots(array $scope): Collection
    {
        return DB::table('timetable_slots as slot')->join('grades', 'grades.id', '=', 'slot.grade_id')
            ->join('sections', 'sections.id', '=', 'slot.section_id')->join('subjects', 'subjects.id', '=', 'slot.subject_id')
            ->where('slot.school_id', $scope['school_id'])->where('slot.school_session_id', $scope['school_session_id'])
            ->orderBy('slot.day')->orderBy('slot.timetable_period_id')->orderBy('slot.id')
            ->get(['slot.id', 'slot.grade_id', 'slot.section_id', 'slot.subject_id', 'slot.day', 'slot.timetable_period_id',
                'grades.title as grade_title', 'sections.title as section_title', 'subjects.title as subject_title'])
            ->map(function ($slot) {
                $slot->class_title = "$slot->grade_title · $slot->section_title";

                return $slot;
            });
    }

    private function scope(int $school, array $data): array
    {
        $scope = ['school_id' => $school, 'school_session_id' => (int) $data['session_id']];
        foreach (['session_id' => 'school_sessions', 'grade_id' => 'grades', 'section_id' => 'sections'] as $key => $table) {
            if (isset($data[$key])) {
                $this->require(DB::table($table)->where('school_id', $school)->where('id', $data[$key])
                    ->where('status', 'active')->exists(), $key, 'Choose an active record in this branch.');
            }
        }
        if (isset($data['grade_id'])) {
            $class = ['school_id' => $school, 'grade_id' => (int) $data['grade_id'], 'section_id' => (int) $data['section_id']];
            $this->require(DB::table('grade_section')->where($class)->exists(), 'section_id', 'Choose a section linked to this grade.');
            $scope += $class;
        }

        return $scope;
    }

    private function days(int $school): array
    {
        return TimetableSetting::where('school_id', $school)->first()?->school_days ?? [1, 2, 3, 4, 5, 6];
    }

    private function subjectKey(object $row): string
    {
        return "$row->grade_id:$row->section_id:$row->subject_id";
    }

    private function cellKey(object $row): string
    {
        return "$row->day:$row->timetable_period_id";
    }

    private function sameClass(object $slot, array $scope): bool
    {
        return (int) $slot->grade_id === $scope['grade_id'] && (int) $slot->section_id === $scope['section_id'];
    }

    private function classRules(): array
    {
        return array_fill_keys(['session_id', 'grade_id', 'section_id'], $this->idRules());
    }

    private function idRules(): array
    {
        return ['required', 'integer', 'min:1'];
    }

    private function require(bool $valid, string $key, string $message): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$key => $message]);
        }
    }
}
