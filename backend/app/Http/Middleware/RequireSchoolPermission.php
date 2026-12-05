<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Api\FamilyFeeReceiptController;
use App\Http\Controllers\Api\FeeInvoiceController;
use App\Http\Controllers\Api\ExamMarkController;
use App\Http\Controllers\Api\ExamResultReleaseController;
use App\Services\BranchModules;
use App\Services\TeacherExamMarkAccess;
use App\Services\TeacherTimetableAccess;
use App\Http\Controllers\Api\TimetableController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireSchoolPermission
{
    public function __construct(private readonly BranchModules $modules) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->route('school')) {
            return $next($request);
        }

        $schoolId = (int) $request->route('school');
        $user = $request->user();

        $permission = $this->requiredPermission($request);
        $module = is_string($permission) ? str($permission)->before('.')->toString() : null;
        if ($module === 'staff_attendance') {
            $module = 'attendance';
        }
        if (in_array($module, ['exam_marks', 'exam_results'], true)) {
            $module = 'exams';
        }
        if ($module === 'teaching') {
            $module = 'academics';
        }
        $writing = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $allowDuringGrace = $request->isMethod('POST') && in_array($request->route()->getActionName(), [
            FeeInvoiceController::class.'@recordPayment',
            FamilyFeeReceiptController::class.'@store',
        ], true);

        if ($user->isSuperAdmin() && ! in_array($permission, ['teaching.view', 'timetable.view', 'staff_attendance.view', 'staff_attendance.manage', 'exams.view', 'exams.manage', 'exam_marks.view', 'exam_marks.manage', 'exam_results.release', 'teaching.manage', 'timetable.manage'], true)) {
            if ($module) {
                $this->modules->assertEnabled($schoolId, $module, $writing, $allowDuringGrace);
            }

            return $next($request);
        }

        $school = $user->activeSchools()->whereKey($schoolId)->first();
        abort_unless($school, 404);

        if ($permission === 'schools.view' && $request->route()->uri() === 'api/schools/{school}') {
            return $next($request);
        }

        abort_if($user->schoolAccessRole($school) === 'student', 403);

        if ($user->schoolAccessRole($school) === 'teacher') {
            $action = $request->route()->getActionName();
            if ($module === 'timetable') {
                abort_unless($action === TimetableController::class.'@index' && ! $writing
                    && ! $request->hasAny(['staff_id', 'grade_id', 'section_id']), 403);
                $staff = app(TeacherTimetableAccess::class)->staffId($user, $school);
                abort_unless($staff !== null, 403);
                $this->modules->assertEnabled($schoolId, 'timetable');
                $request->attributes->set(TeacherTimetableAccess::STAFF_ATTRIBUTE, $staff);

                return $next($request);
            }
            abort_if(in_array($action, [ExamMarkController::class.'@results', ExamResultReleaseController::class.'@show'], true), 403);
            if (in_array($action, [ExamMarkController::class.'@index', ExamMarkController::class.'@update'], true)) {
                $this->modules->assertEnabled($schoolId, 'academics');
                $permission = 'exam_marks.view';
                $request->attributes->set(TeacherExamMarkAccess::REQUEST_ATTRIBUTE, true);
            }
        }

        if (in_array($permission, ['teaching.view', 'timetable.view'], true)) {
            abort_unless(in_array($user->schoolAccessRole($school), ['admin', 'school_admin', 'owner', 'group_admin'], true), 403);
        }

        $allowed = is_array($permission)
            ? collect($permission)->contains(fn (string $name) => $user->hasSchoolPermission($school, $name))
            : $user->hasSchoolPermission($school, $permission);
        if ($permission === 'timetable.view') {
            $allowed = $allowed || $user->hasSchoolPermission($school, 'timetable.manage');
        }
        if (in_array($permission, ['staff_attendance.manage', 'exams.manage', 'exam_marks.manage', 'exam_results.release', 'teaching.manage', 'timetable.manage'], true)) {
            $adminRoles = ['admin', 'school_admin'];
            $isBranchAdmin = $user->schools()->whereKey($schoolId)->wherePivot('is_active', true)
                ->wherePivotIn('role', $adminRoles)->exists();
            // Organisation ownership takes precedence in the general permission resolver.
            $allowed = $isBranchAdmin && ($allowed || $user->roles()->where('roles.team_id', $schoolId)
                ->whereIn('roles.name', $adminRoles)
                ->whereHas('permissions', fn ($query) => $query->where('name', $permission))->exists());
        }
        abort_unless($allowed, 403, 'You do not have permission to perform this action for the selected school.');
        if ($module) {
            $this->modules->assertEnabled($schoolId, $module, $writing, $allowDuringGrace);
        }

        return $next($request);
    }

    private function requiredPermission(Request $request): string|array
    {
        $path = trim($request->path(), '/');
        $segments = explode('/', $path);
        $schoolIndex = array_search('schools', $segments, true);
        $resource = $segments[($schoolIndex === false ? 1 : $schoolIndex + 2)] ?? '';
        $method = strtoupper($request->method());
        $action = in_array($method, ['GET', 'HEAD'], true) ? 'view' : 'manage';

        if ($resource === 'schools') {
            return $action === 'view' ? 'schools.view' : 'schools.manage';
        }

        if ($resource === 'exams' && ($segments[$schoolIndex + 4] ?? null) === 'release') {
            return $action === 'view' ? 'exam_marks.view' : 'exam_results.release';
        }

        $module = match ($resource) {
            'users' => 'users',
            'roles' => 'roles',
            'students' => 'students',
            'student-inquiries' => 'inquiries',
            'guardians' => 'guardians',
            'attendance' => 'attendance',
            'teaching-assignments' => 'teaching',
            'timetable' => 'timetable',
            'staff-attendance' => 'staff_attendance',
            'exams' => in_array($segments[$schoolIndex + 4] ?? null, ['marks', 'results'], true) ? 'exam_marks' : 'exams',
            'grades', 'sections', 'subjects', 'sessions' => 'academics',
            'staff', 'staff-lookups' => 'staff',
            'fee-years', 'fee-students', 'fee-types', 'legacy-fee-types', 'fee-discounts', 'fee-groups', 'fee-masters', 'fee-invoices', 'family-fee-receipts' => 'fees',
            'expenses', 'expense-heads' => 'expenses',
            default => 'schools',
        };

        if ($module === 'users') {
            return 'users.manage';
        }
        if ($module === 'roles') {
            if (in_array($method, ['GET', 'HEAD'], true)) {
                return ['roles.manage', 'users.manage'];
            }

            return "{$module}.manage";
        }

        if ($module === 'attendance' && $action === 'manage' && $method !== 'PUT') {
            $action = 'view';
        }

        return "{$module}.{$action}";
    }
}
