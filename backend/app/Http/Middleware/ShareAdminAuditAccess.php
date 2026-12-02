<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\Api\BranchFinanceReconciliationReportController;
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
        }

        return $next($request);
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
