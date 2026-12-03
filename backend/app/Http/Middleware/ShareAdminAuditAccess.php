<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\Api\BranchFinanceReconciliationReportController;
use App\Http\Controllers\Api\PostedFamilyReceiptController;
use App\Models\School;
use App\Models\User;
use App\Services\BranchAuditLog;
use App\Services\BranchModules;
use App\Services\SchoolWebsiteAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ShareAdminAuditAccess
{
    public function __construct(
        private readonly BranchAuditLog $audit,
        private readonly SchoolWebsiteAccess $websites,
        private readonly BranchModules $modules,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin/*') || $request->route()?->getDomain() === 'admin.taleemfinder.pk') {
            Inertia::share('canManageSchoolWebsite', fn () => $this->websites->branchIds($request->user())->isNotEmpty());
            Inertia::share('canViewAuditLog', fn () => $this->audit->canView($request->user()));
            Inertia::share('canViewReports', fn () => $this->canViewReports($request->user()));
            Inertia::share('branchContext', fn () => $this->branchContext($request));
        }

        return $next($request);
    }

    private function branchContext(Request $request): ?array
    {
        $user = $request->user();
        if (! $user?->canEnterSchoolhouse()) {
            return null;
        }

        $platform = Gate::forUser($user)->allows('moderateListings', School::class);
        $schools = $platform ? School::query() : $user->activeSchools();
        $id = $request->route('branch') ?? $request->route('school');
        $branch = is_numeric($id) ? $schools->find($id) : (! $platform ? $schools->orderBy('name')->first() : null);
        if (! $branch || $user->schoolAccessRole($branch) === 'student') {
            return null;
        }

        $catalogue = $this->modules->forBranch($branch->id);
        $enabled = $catalogue->where('enabled', true)->pluck('slug')->all();
        $modules = $platform ? $enabled : array_values(array_intersect($enabled, $user->schoolhouseOperationModules($branch)));
        $reports = ($platform || AdminReportController::hasReportRoleAndPermission($user, $branch))
            && BranchFinanceReconciliationReportController::reportsEnabled($branch, $catalogue->firstWhere('slug', 'reports'));
        $canReadYears = $platform || (in_array('academics', $enabled, true) && $user->hasSchoolPermission($branch, 'academics.view'))
            || (in_array('fees', $enabled, true) && $user->hasSchoolPermission($branch, 'fees.manage')) || $reports;

        $session = $canReadYears ? $branch->schoolSessions()->where('is_current', true)->first() : null;

        return [
            'branch' => $branch->only('id', 'name'),
            'modules' => $modules,
            'canOpenExams' => ! $platform && in_array('exams', $modules, true)
                && ($user->hasSchoolPermission($branch, 'exams.view') || $user->hasSchoolPermission($branch, 'exams.manage')),
            'academicsEnabled' => in_array('academics', $enabled, true) && $user->hasSchoolPermission($branch, 'academics.view'),
            'financeGrants' => app(PostedFamilyReceiptController::class)->workspaceGrants($user, $branch, $this->modules),
            'reports' => $reports,
            'members' => $platform || $user->hasSchoolPermission($branch, 'users.manage'),
            'roles' => $platform || $user->hasSchoolPermission($branch, 'roles.manage'),
            'years' => $canReadYears ? $branch->configuredAcademicYears() : [],
            'currentYear' => $session ? $session->starts_on->format('Y').'-'.$session->ends_on->format('Y') : null,
        ];
    }

    private function canViewReports(?User $user): bool
    {
        if (! $user?->canEnterSchoolhouse()) {
            return false;
        }

        $platform = Gate::forUser($user)->allows('moderateListings', School::class);
        $schools = $platform ? School::query() : $user->activeSchools();

        return $schools->lazyById(column: 'schools.id', alias: 'id')->contains(fn (School $branch) =>
            ($platform || AdminReportController::hasReportRoleAndPermission($user, $branch))
            && BranchFinanceReconciliationReportController::reportsEnabled(
                $branch, $this->modules->forBranch($branch->id)->firstWhere('slug', 'reports'),
            ));
    }
}
