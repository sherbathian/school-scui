<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\BranchFinanceReconciliationReportController;
use App\Models\School;
use App\Models\User;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchModules;
use App\Services\Reports\AttendanceReports;
use App\Services\Reports\ReportFilters;
use App\Services\Reports\StaffReports;
use App\Services\Reports\StudentReports;
use App\Services\V4OverdueBalances;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class AdminReportController
{
    private const REPORT_ROLES = ['admin', 'school_admin', 'account', 'accountant', 'owner', 'group_admin', 'group_viewer'];

    public function __invoke(Request $request, BranchModules $modules, AttendanceReports $attendance, StudentReports $students, StaffReports $staff, ?int $school = null): Response
    {
        $user = $request->user();
        abort_unless($user->canEnterSchoolhouse(), 403);
        $platform = Gate::forUser($user)->allows('moderateListings', School::class);
        $print = $request->routeIs('*admin.reports.print', '*admin.reports.all.print', '*admin.reports.overdue.print');
        $csv = $request->routeIs('*admin.reports.csv', '*admin.reports.all.csv', '*admin.reports.overdue.csv');
        $allBranches = $request->routeIs('*admin.reports.all*');
        $schoolQuery = $platform ? School::query() : $user->activeSchools();
        $group = $school === null ? null : (clone $schoolQuery)->whereKey($school)->value('group_id');
        $comparisonGroups = $platform ? [] : DB::table('school_group_user')
            ->where('user_id', $user->id)->where('is_active', true)
            ->whereIn('role', ['owner', 'group_admin', 'group_viewer'])->pluck('school_group_id')->map(fn ($id) => (int) $id)->all();
        abort_if($allBranches && ($group === null || ! in_array((int) $group, $comparisonGroups, true)), 403);

        $schools = $schoolQuery
            ->when($allBranches, fn ($query) => $query->where('group_id', $group))
            ->when(! $allBranches && ($print || $csv), fn ($query) => $query->whereKey($school))
            ->orderBy('name')->orderBy('id')->get();
        $branchModules = [];
        $available = $schools->filter(function (School $branch) use ($user, $platform, $modules, &$branchModules): bool {
            if (! $platform && ! self::hasReportRoleAndPermission($user, $branch)) {
                return false;
            }
            $branchModules[$branch->id] = $modules->forBranch($branch->id);

            return BranchFinanceReconciliationReportController::reportsEnabled($branch, $branchModules[$branch->id]->firstWhere('slug', 'reports'));
        });

        $branch = $school === null ? $available->first() : $available->find($school);
        abort_unless($branch, 403);
        $navigation = [
            'operations' => $platform || array_intersect(
                $user->schoolhouseOperationModules($branch),
                $branchModules[$branch->id]->where('enabled', true)->pluck('slug')->all(),
            ) !== [],
            'schoolAccess' => array_values(array_filter(['members', 'roles'], fn (string $screen) =>
                $user->hasSchoolPermission($branch, $screen === 'members' ? 'users.manage' : 'roles.manage'))),
        ];
        $canCompare = $branch->group_id !== null && in_array((int) $branch->group_id, $comparisonGroups, true);
        $catalogue = AttendanceReports::CATALOGUE + StudentReports::CATALOGUE + StaffReports::CATALOGUE;
        $candidates = $allBranches ? $available : collect([$branch]);
        $access = $candidates->mapWithKeys(function (School $candidate) use ($branchModules, $platform, $user, $catalogue): array {
            $enabled = $branchModules[$candidate->id]->where('enabled', true)->pluck('slug')->all();
            $permissions = $platform ? [] : $user->permissionsForSchool($candidate);
            $options = array_filter($catalogue, function (array $definition) use ($enabled, $permissions, $platform): bool {
                $source = $definition['module'] ?? 'attendance';
                $permission = $source === 'inquiries' ? 'students.view' : $source.'.view';

                return in_array($source, $enabled, true) && ($platform || in_array($permission, $permissions, true));
            });

            return [$candidate->id => array_keys($options)];
        });
        $options = array_intersect_key($catalogue, array_flip($access->flatten()->unique()->all()));
        $overdue = $request->routeIs('*admin.reports.overdue.*') ? 'v4-overdue' : $request->query('report');
        $canViewOverdue = ! $allBranches && $this->canViewOverdue($user, $branch, $branchModules[$branch->id]);
        if ($canViewOverdue) {
            $options['v4-overdue'] = ['title' => 'Overdue balances (v4)', 'dates' => false, 'fields' => ['grade', 'section']];
        }
        if ($overdue === 'v4-overdue' || ($overdue === null && ! $csv && ! $print && array_key_first($options) === 'v4-overdue')) {
            abort_unless($canViewOverdue, 403);

            return $this->overdue($request, $branch, $available, $options, $platform, $canCompare, $csv, $print, $navigation);
        }
        $requested = $overdue;
        if ($requested !== null && (! is_string($requested) || ! isset($catalogue[$requested]))) {
            throw ValidationException::withMessages(['report' => 'Select a valid report.']);
        }
        $report = $requested ?? ((! $allBranches && ($csv || $print)) ? 'daily' : (array_key_first($options) ?? 'daily'));
        $definition = $options[$report] ?? $catalogue[$report];
        $canViewReport = isset($options[$report]);
        abort_if(! $canViewReport && ($print || $csv || $request->hasAny(['report', 'threshold', 'from', 'to', 'session', 'grade', 'section'])), 403);

        $included = $candidates->filter(fn (School $candidate) => in_array($report, $access[$candidate->id], true));
        $ids = $included->pluck('id')->all();
        $filters = $canViewReport ? ReportFilters::forReport($request, $ids, $report, $definition, $allBranches) : [];
        $provider = match ($definition['module'] ?? 'attendance') {
            'staff' => $staff,
            'students', 'inquiries' => $students,
            'attendance' => $attendance,
        };
        $classIds = [];
        if ($allBranches) {
            foreach (['grade' => 'grades', 'section' => 'sections'] as $field => $table) {
                if (isset($filters[$field])) {
                    $classIds[$field] = DB::table($table)->whereIn('school_id', $ids)
                        ->where('title', $filters[$field])->pluck('id', 'school_id');
                }
            }
        }
        $rows = $included->flatMap(function (School $candidate) use ($allBranches, $provider, $report, $filters, $classIds): array {
            $branchFilters = $filters;
            foreach ($classIds as $field => $idsByBranch) {
                if (! isset($idsByBranch[$candidate->id])) {
                    return [];
                }
                $branchFilters[$field] = $idsByBranch[$candidate->id];
            }
            $rows = $provider->rows($report, $candidate, $branchFilters);

            return $allBranches ? array_map(fn (array $row) => [$candidate->name, ...$row], $rows) : $rows;
        })->all();
        if ($allBranches) {
            $definition['columns'] = ['Branch', ...$definition['columns']];
            $definition['filename'] = 'organisation-'.$definition['filename'];
        }

        if ($csv) {
            return response()->streamDownload(function () use ($rows, $definition): void {
                $stream = fopen('php://output', 'w');
                fputcsv($stream, $definition['columns'], escape: '');
                foreach ($rows as $row) {
                    fputcsv($stream, array_map(fn ($value) => is_string($value) && preg_match('/^\\s*[=+@-]|^[\\t\\r\\n]/', $value)
                        ? "'".$value : $value, $row), escape: '');
                }
                fclose($stream);
            }, $definition['filename'], ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        Inertia::setRootView('admin.app');
        $fields = $canViewReport && ! $print ? ReportFilters::fields($definition) : [];
        $sessions = [];
        if (in_array('session', $fields, true)) {
            $sessions = $provider === $staff
                ? DB::table('school_sessions')->whereIn('school_id', $ids)->orderByDesc('starts_on')->pluck('title')->unique()->values()
                : DB::table('enrollments')->whereIn('school_id', $ids)->distinct()->orderByDesc('academic_year')->pluck('academic_year');
        }

        return Inertia::render('Admin/Reports', [
            ...$navigation,
            'adminName' => $user->name,
            'platform' => $platform,
            'branch' => $branch->only('id', 'name'),
            'branches' => $available->values()->map->only('id', 'name'),
            'allBranches' => $allBranches,
            'canCompare' => $canCompare,
            'organisationName' => $allBranches ? DB::table('school_groups')->where('id', $group)->value('name') : null,
            'canViewAttendance' => isset($options['daily']),
            'canViewReport' => $canViewReport,
            'filters' => $filters,
            'report' => $report,
            'title' => $definition['title'],
            'reportOptions' => array_map(fn (array $option) => [
                'title' => $option['title'], 'dates' => $option['dates'] ?? true, 'fields' => ReportFilters::fields($option),
            ], $options),
            'columns' => $definition['columns'],
            'rows' => $rows,
            'print' => $print,
            'sessions' => $sessions,
            'grades' => in_array('grade', $fields, true) ? $this->classOptions('grades', $ids, $allBranches) : [],
            'sections' => in_array('section', $fields, true) ? $this->classOptions('sections', $ids, $allBranches) : [],
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public static function hasReportRoleAndPermission(User $user, School $branch): bool
    {
        return in_array($user->schoolAccessRole($branch), self::REPORT_ROLES, true)
            && $user->hasSchoolPermission($branch, 'reports.view');
    }

    private function canViewOverdue(User $user, School $branch, Collection $modules): bool
    {
        return $user->is_active && $branch->status === 'active'
            && $user->schools()->whereKey($branch->id)->wherePivot('is_active', true)->exists()
            && self::hasReportRoleAndPermission($user, $branch)
            && BranchFinanceReconciliationReportController::reportsEnabled($branch, $modules->firstWhere('slug', 'reports'))
            && ($modules->firstWhere('slug', 'fees')['enabled'] ?? false)
            && $user->hasSchoolPermission($branch, 'fees.view')
            && app(BranchFinanceAvailability::class)->allows($branch->id);
    }

    private function overdue(Request $request, School $branch, Collection $available, array $options, bool $platform, bool $canCompare, bool $csv, bool $print, array $navigation): Response
    {
        $school = $branch->id;
        $timezone = DB::table('branch_accounting_settings')->where('school_id', $school)->value('timezone') ?? 'Asia/Karachi';
        $today = today($timezone)->toDateString();
        $filters = array_filter($request->validate([
            'as_of' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'grade' => ['nullable', 'integer', Rule::exists('grades', 'id')->where('school_id', $school)],
            'section' => ['nullable', 'integer', Rule::exists('sections', 'id')->where('school_id', $school)],
            'age' => ['nullable', Rule::in(['1-30', '31-60', 'over60'])],
            'sort' => ['nullable', Rule::in(['total', 'oldest', 'name'])],
        ]), fn ($value) => $value !== null);
        $date = $filters['as_of'] ?? $today;
        $source = app(V4OverdueBalances::class)->rowsForBranch($school, $date, $filters);
        $format = static fn (int $amount): string => sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
        $columns = ['Student', 'Admission number', 'Class', 'Section', 'Guardian', 'Overdue (PKR)', 'Oldest due date', 'Days overdue', 'Charges'];
        $rows = $source->map(fn (array $row) => [
            $row['student_name'], $row['admission_number'], $row['class'], $row['section'], $row['guardian_name'],
            $format($row['overdue_minor']), $row['oldest_due_date'], $row['days_overdue'],
            implode("\n", array_map(fn (array $charge) => implode(' · ', [
                $charge['fee_type'], $charge['billing_month'], $charge['due_date'], 'PKR '.$format($charge['remaining_minor']),
            ]), $row['charges'])),
        ])->all();
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($csv) {
            $code = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $branch->branch_code);
            $code = trim($code, '-') ?: $school;

            return response()->streamDownload(function () use ($columns, $rows): void {
                $stream = fopen('php://output', 'w');
                fwrite($stream, "\xEF\xBB\xBF");
                fputcsv($stream, $columns, escape: '');
                foreach ($rows as $row) {
                    fputcsv($stream, array_map(fn ($cell) => is_string($cell) && preg_match('/^\\s*[=+@-]|^[\\t\\r\\n]/', $cell)
                        ? "'".$cell : $cell, $row), escape: '');
                }
                fclose($stream);
            }, "overdue-balances-$code-$date.csv", $headers + ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $totals = $source->groupBy(fn (array $row) => $row['class'] ?? 'Unassigned')->sortKeys()
            ->map(fn ($group, $class) => ['class' => (string) $class, 'amount_minor' => $group->sum('overdue_minor')])->values();
        $overdue = ['rows' => $source->all(), 'as_of' => $date, 'currency' => 'PKR',
            'total_minor' => $source->sum('overdue_minor'), 'student_count' => $source->count(), 'by_class' => $totals->all()];
        $grades = $this->classOptions('grades', [$school], false);
        $sections = $this->classOptions('sections', [$school], false);
        $title = 'Overdue balances (v4)';
        $filters = ['as_of' => $date] + $filters;
        if ($print) {
            $labels = [
                'Class' => collect($grades)->firstWhere('id', $filters['grade'] ?? null)?->title ?? 'All',
                'Section' => collect($sections)->firstWhere('id', $filters['section'] ?? null)?->title ?? 'All',
                'Days overdue' => ['1-30' => '1–30', '31-60' => '31–60', 'over60' => 'Over 60'][$filters['age'] ?? ''] ?? 'All',
                'Sort' => ['name' => 'Student name', 'oldest' => 'Oldest due date'][$filters['sort'] ?? ''] ?? 'Highest balance',
            ];

            return response()->view('admin.v4-overdue-report', compact('branch', 'title', 'overdue', 'columns', 'rows', 'labels', 'format'), 200, $headers);
        }

        Inertia::setRootView('admin.app');

        return Inertia::render('Admin/Reports', [
            ...$navigation,
            'adminName' => $request->user()->name, 'platform' => $platform,
            'branch' => $branch->only('id', 'name'), 'branches' => $available->values()->map->only('id', 'name'),
            'allBranches' => false, 'canCompare' => $canCompare, 'canViewReport' => true, 'print' => false,
            'title' => $title, 'report' => 'v4-overdue', 'filters' => $filters, 'sessions' => [],
            'reportOptions' => array_map(fn (array $option) => [
                'title' => $option['title'], 'dates' => $option['dates'] ?? true, 'fields' => ReportFilters::fields($option),
            ], $options),
            'overdue' => $overdue, 'columns' => $columns, 'rows' => $rows, 'grades' => $grades, 'sections' => $sections,
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    private function classOptions(string $table, array $schoolIds, bool $allBranches): array
    {
        $query = DB::table($table)->whereIn('school_id', $schoolIds)->orderBy('title');

        return $allBranches
            ? $query->distinct()->pluck('title')->map(fn (string $title) => ['id' => $title, 'title' => $title])->all()
            : $query->get(['id', 'title'])->all();
    }
}
