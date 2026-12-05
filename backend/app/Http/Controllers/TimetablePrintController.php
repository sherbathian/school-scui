<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\TimetableController;
use App\Models\School;
use App\Services\BranchModules;
use App\Services\TeacherTimetableAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class TimetablePrintController
{
    public function __construct(
        private readonly BranchModules $modules,
        private readonly TeacherTimetableAccess $teachers,
        private readonly TimetableController $timetable,
    ) {}

    public function classGrid(Request $request, int $school): Response
    {
        $branch = $this->branch($request, $school);
        $this->authorizeBranchPrint($request, $branch);
        $data = $request->validate([
            'session_id' => ['required', 'integer', 'min:1'], 'grade_id' => ['required', 'integer', 'min:1'],
            'section_id' => ['required', 'integer', 'min:1'], 'staff_id' => ['prohibited'],
        ]);
        $grid = $this->timetable->index($request, $school)->getData(true)['data'];
        $grade = DB::table('grades')->where('school_id', $school)->where('id', $data['grade_id'])->value('title');
        $section = DB::table('sections')->where('school_id', $school)->where('id', $data['section_id'])->value('title');

        return $this->print($branch, $grid, $data['session_id'], "$grade · $section", false);
    }

    public function teacherGrid(Request $request, int $school): Response
    {
        $branch = $this->branch($request, $school);
        $own = $request->user()->schoolAccessRole($branch) === 'teacher';
        if ($own) {
            abort_if($request->hasAny(['staff_id', 'grade_id', 'section_id']), 403);
            $staffId = $this->teachers->staffId($request->user(), $branch);
            abort_unless($staffId !== null, 403);
            $request->attributes->set(TeacherTimetableAccess::STAFF_ATTRIBUTE, $staffId);
        } else {
            $this->authorizeBranchPrint($request, $branch);
            $staffId = $request->validate(['staff_id' => ['required', 'integer', 'min:1']])['staff_id'];
        }
        $grid = $this->timetable->index($request, $school)->getData(true)['data'];
        $staff = DB::table('staff')->where('school_id', $school)->where('status', 'active')->whereNull('deleted_at')
            ->find($staffId, ['first_name', 'last_name']);
        abort_unless($staff, 404);

        return $this->print($branch, $grid, $request->integer('session_id'), trim($staff->first_name.' '.$staff->last_name), true);
    }

    private function branch(Request $request, int $school): School
    {
        $branch = $request->user()->activeSchools()->findOrFail($school);
        $this->modules->assertEnabled($school, 'timetable');

        return $branch;
    }

    private function authorizeBranchPrint(Request $request, School $school): void
    {
        $user = $request->user();
        abort_unless(in_array($user->schoolAccessRole($school), ['admin', 'school_admin', 'owner', 'group_admin'], true)
            && ($user->hasSchoolPermission($school, 'timetable.view') || $user->hasSchoolPermission($school, 'timetable.manage')), 403);
    }

    private function print(School $branch, array $grid, int $sessionId, string $title, bool $teacher): Response
    {
        $session = $branch->schoolSessions()->findOrFail($sessionId)->title;
        $cells = collect($grid['slots'])->groupBy(fn ($slot) => $slot['day'].':'.$slot['timetable_period_id']);
        $weekdays = [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

        return response()->view('admin.timetable-print', compact('branch', 'grid', 'session', 'title', 'teacher', 'cells', 'weekdays'),
            200, ['Cache-Control' => 'private, no-store']);
    }
}
