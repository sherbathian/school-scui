<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\BranchModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BranchFinanceEnablementTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = '2026_12_04_000000_register_finance_modules.php';

    public function test_catalogue_upgrade_is_reversible_idempotent_and_leaves_branch_defaults_unchanged(): void
    {
        $branch = School::factory()->create();
        $migration = require database_path('migrations/'.self::MIGRATION);
        $modules = app(BranchModules::class);

        $migration->down();
        $before = $modules->forBranch($branch->id);
        $migration->up();
        $migration->up();

        $this->assertSame(2, DB::table('modules')->whereIn('slug', ['finance', 'finance_posting'])->count());
        $this->assertSame(2, DB::table('module_dependencies')->whereIn('module_id', $this->financeIds())->count());
        $this->assertSame(0, DB::table('school_modules')->whereIn('module_id', $this->financeIds())->count());
        foreach ([$branch, School::factory()->create()] as $school) {
            $catalogue = $modules->forBranch($school->id)->keyBy('slug');
            foreach (['finance', 'finance_posting'] as $slug) {
                $this->assertFalse($catalogue[$slug]['enabled']);
                $this->assertFalse($catalogue[$slug]['switched_on']);
            }
            $this->assertSame($before->all(), $catalogue->except(['finance', 'finance_posting'])->values()->all());
        }

        $migration->down();
        $this->assertSame($before->all(), $modules->forBranch($branch->id)->all());
        $migration->up();
    }

    public function test_platform_admin_switches_and_audits_finance_with_dependencies_and_no_implicit_posting(): void
    {
        $school = School::factory()->create();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]));
        $base = "/api/admin/branches/{$school->id}/modules";

        $this->patchJson("$base/finance_posting", ['enabled' => true])->assertConflict();
        $this->patchJson("$base/fees", ['enabled' => false])->assertOk();
        $this->patchJson("$base/finance", ['enabled' => true])->assertConflict();
        $this->patchJson("$base/fees", ['enabled' => true])->assertOk();
        $this->patchJson("$base/finance", ['enabled' => true])->assertOk();
        $this->assertFalse(app(BranchModules::class)->forBranch($school->id)->firstWhere('slug', 'finance_posting')['enabled']);

        $this->patchJson("$base/finance_posting", ['enabled' => true])->assertOk();
        $this->patchJson("$base/finance_posting", ['enabled' => false])->assertOk();
        $this->patchJson("$base/finance", ['enabled' => false])->assertOk();
        foreach (['finance', 'finance_posting'] as $slug) {
            foreach (['module.enabled', 'module.disabled'] as $action) {
                $this->assertDatabaseHas('branch_audit_entries', ['school_id' => $school->id, 'target_id' => $slug, 'action' => $action]);
            }
        }
    }

    private function financeIds(): array
    {
        return DB::table('modules')->whereIn('slug', ['finance', 'finance_posting'])->pluck('id')->all();
    }

}
