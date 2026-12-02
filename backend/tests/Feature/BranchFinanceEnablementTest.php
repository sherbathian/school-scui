<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\BranchAccountingPeriods;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchFinanceReconciliationReport;
use App\Services\BranchModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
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

    public function test_production_availability_preserves_the_pilot_and_enforces_branch_and_server_switches(): void
    {
        [$pilot, $branch, $other] = School::factory()->count(3)->create()->all();
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => [
            'enabled' => true, 'branch_id' => (string) $pilot->id, 'currency' => 'PKR', 'writes_enabled' => true,
        ]]);
        $availability = app(BranchFinanceAvailability::class);

        $this->assertTrue($availability->allows($pilot->id, writing: true));
        $this->assertFalse($availability->allows($branch->id));
        $this->switchOn($branch, 'finance_posting');
        $this->assertFalse($availability->allows($branch->id, writing: true));
        DB::table('school_modules')->where('school_id', $branch->id)->delete();
        $this->switchOn($branch, 'finance');
        $this->assertTrue($availability->allows($branch->id));
        $this->assertFalse($availability->allows($branch->id, writing: true));
        $this->assertFalse($availability->allows($other->id));

        $this->switchOn($branch, 'finance_posting');
        $this->assertTrue($availability->allows($branch->id, writing: true));
        $this->assertSame(1, app(BranchModules::class)->adoption(now())->firstWhere('label', 'Finance')['value']);

        config(['finance_reporting.operational.writes_enabled' => false]);
        $this->assertFalse($availability->allows($pilot->id, writing: true));
        $this->assertFalse($availability->allows($branch->id, writing: true));
        $this->assertTrue($availability->allows($branch->id));

        config(['finance_reporting.operational.currency' => 'USD']);
        $this->assertFalse($availability->allows($branch->id));
        config(['finance_reporting.operational.currency' => 'PKR', 'finance_reporting.operational.enabled' => false]);
        $this->assertFalse($availability->allows($branch->id));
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

    public function test_subscribed_branches_opt_in_without_plan_edits_and_grace_stays_read_only(): void
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'R40 Group', 'slug' => 'r40-group']);
        $plan = DB::table('plans')->insertGetId(['name' => 'R40 Plan', 'slug' => 'r40-plan']);
        foreach (['fees', 'students'] as $slug) {
            DB::table('plan_modules')->insert([
                'plan_id' => $plan, 'module_id' => DB::table('modules')->where('slug', $slug)->value('id'),
            ]);
        }
        $subscription = DB::table('school_subscriptions')->insertGetId([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => now()->subDay(),
        ]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $unverified = School::factory()->create(['group_id' => $group, 'verified_at' => null]);
        $this->productionFinance();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]));
        $base = "/api/admin/branches/{$school->id}/modules";
        $modules = app(BranchModules::class);
        $availability = app(BranchFinanceAvailability::class);
        $existing = fn () => $modules->forBranch($school->id)->keyBy('slug')->except(['finance', 'finance_posting'])->all();
        $before = $existing();

        $this->patchJson("$base/finance", ['enabled' => true])->assertOk();
        $this->patchJson("$base/finance_posting", ['enabled' => true])->assertOk();
        $this->assertTrue($availability->allows($school->id, writing: true));
        $this->assertSame($before, $existing());
        $this->assertSame(2, DB::table('plan_modules')->where('plan_id', $plan)->count());
        $this->switchOn($unverified, 'finance');
        $this->assertFalse($availability->allows($unverified->id));

        DB::table('school_subscriptions')->where('id', $subscription)->update([
            'status' => 'grace', 'grace_ends_at' => now()->addDay(),
        ]);
        $this->assertTrue($availability->allows($school->id));
        // R33: posting stays writable during grace
        $this->assertTrue($availability->allows($school->id, writing: true));
        foreach (['expired', 'cancelled'] as $status) {
            DB::table('school_subscriptions')->where('id', $subscription)->update(['status' => $status]);
            $this->assertFalse($availability->allows($school->id));
            $this->assertFalse($modules->forBranch($school->id)->firstWhere('slug', 'finance')['entitled']);
        }
    }

    public function test_standard_reconciliation_is_available_only_for_the_opted_in_branch(): void
    {
        $branch = School::factory()->create();
        $other = School::factory()->create();
        $this->productionFinance();
        $this->switchOn($branch, 'finance');
        $user = $this->member($branch, 'fees.reconciliation.view');
        $this->grant($user, $other, 'fees.reconciliation.view');
        foreach ([$branch, $other] as $school) {
            $this->switchOn($school, 'reports');
        }
        $this->mock(BranchFinanceReconciliationReport::class)
            ->shouldReceive('forBranch')->once()->with($branch->id, '2026-12', '2026-12-01')->andReturn(['test' => 'standard']);
        $query = '?month=2026-12&cutoff=2026-12-01';

        $this->actingAs($user)->getJson("/api/schools/{$branch->id}/finance-reconciliation".$query)
            ->assertOk()->assertJsonPath('data.test', 'standard');
        $this->getJson("/api/schools/{$other->id}/finance-reconciliation".$query)->assertForbidden();
    }

    public function test_pilot_reader_retains_server_wide_source_selection_and_requires_finance(): void
    {
        $branch = School::factory()->create();
        $this->productionFinance();
        $this->switchOn($branch, 'reports');
        $this->actingAs($this->member($branch, 'fees.reconciliation.view'));
        $url = route('finance.pilot.reader', ['school' => $branch->id, 'month' => '2026-12', 'cutoff' => '2026-12-01']);
        $report = $this->mock(BranchFinanceReconciliationReport::class);
        $this->getJson($url)->assertForbidden();

        $this->switchOn($branch, 'finance');
        $this->assertSame('legacy', config('finance_reporting.pilot_reader'));
        foreach (['legacy', 'v4'] as $source) {
            config(['finance_reporting.pilot_reader' => $source]);
            $report->shouldReceive('forSource')->once()->with($branch->id, '2026-12', '2026-12-01', $source)
                ->andReturn(['test' => $source]);
            $this->getJson($url)->assertOk()->assertJsonPath('data.test', $source);
        }
    }

    public function test_read_only_challan_and_receipt_permissions_follow_the_branch_switches(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
        $school = School::factory()->create();
        $this->productionFinance();
        [$student, $charge] = $this->charge($school);
        $poster = $this->member($school, 'fees.receipt.post', 'fees.receipt.reverse');
        $viewer = $this->member($school);
        $challan = route('admin.fees.challan', ['school' => $school->id, 'student' => $student, 'month' => '2026-12']);
        $receipts = "/api/schools/{$school->id}/posted-family-receipts";
        $headers = ['Idempotency-Key' => 'r40-payment'];
        $payment = [
            'received_on' => '2026-12-01', 'deposit_account' => 'cash', 'amount_minor' => 1500,
            'allocations' => [['charge_id' => $charge, 'amount_minor' => 1500]],
        ];
        $this->actingAs($poster)->get($challan)->assertOk()->assertViewHas('showPayments', false);
        $this->switchOn($school, 'finance');
        $this->get($challan)->assertOk()->assertViewHas('showPayments', true);
        $this->postJson($receipts, $payment, $headers)->assertForbidden();
        $this->postJson("$receipts/1/reversal", ['reason' => 'duplicate'], $headers)->assertForbidden();

        $this->switchOn($school, 'finance_posting');
        config(['finance_reporting.operational.writes_enabled' => false]);
        $this->postJson($receipts, $payment, $headers)->assertForbidden();
        config(['finance_reporting.operational.writes_enabled' => true]);

        $periods = app(BranchAccountingPeriods::class);
        $periods->configureTimezone($school->id, 'Asia/Karachi');
        $periods->open($poster->id, $school->id, '2026-12');
        $this->actingAs($viewer)->postJson($receipts, $payment, $headers)->assertForbidden();
        $this->actingAs($poster)->postJson($receipts, $payment, $headers)->assertOk();
        $this->assertDatabaseCount('posted_family_receipts', 1);
    }

    private function productionFinance(): void
    {
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => [
            'enabled' => true, 'branch_id' => null, 'currency' => 'PKR', 'writes_enabled' => true,
        ]]);
    }

    private function member(School $school, string ...$permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->grant($user, $school, ...$permissions);

        return $user;
    }

    private function grant(User $user, School $school, string ...$permissions): void
    {
        $school->users()->attach($user, ['role' => 'admin']);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);
        $user->unsetRelation('permissions')->givePermissionTo(...$permissions);
        $registrar->setPermissionsTeamId(null);
        $user->unsetRelation('permissions');
    }

    private function charge(School $school): array
    {
        $scope = ['school_id' => $school->id];
        $student = DB::table('students')->insertGetId($scope + [
            'admission_number' => 'R40-1', 'first_name' => 'Synthetic', 'last_name' => 'Student',
        ]);
        $session = DB::table('school_sessions')->insertGetId($scope + [
            'title' => 'R40 Session', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $group = DB::table('fee_groups')->insertGetId($scope + ['title' => 'R40 Group']);
        $type = DB::table('fee_types')->insertGetId($scope + ['title' => 'R40 Tuition']);
        $money = $scope + [
            'school_session_id' => $session, 'billing_month' => '2026-12', 'due_date' => '2026-12-15', 'amount' => '50.00',
        ];
        $master = DB::table('fee_masters')->insertGetId($money + ['fee_group_id' => $group, 'fee_type_id' => $type]);
        $charge = DB::table('student_fee_charges')->insertGetId($money + ['fee_master_id' => $master, 'student_id' => $student]);

        return [$student, $charge];
    }

    private function financeIds(): array
    {
        return DB::table('modules')->whereIn('slug', ['finance', 'finance_posting'])->pluck('id')->all();
    }

    private function switchOn(School $branch, string $slug): void
    {
        DB::table('school_modules')->insert([
            'school_id' => $branch->id,
            'module_id' => DB::table('modules')->where('slug', $slug)->value('id'),
            'is_enabled' => true,
        ]);
    }
}
