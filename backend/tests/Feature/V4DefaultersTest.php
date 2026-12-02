<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\PostedFamilyReceiptController;
use App\Models\School;
use App\Models\User;
use App\Services\BranchModules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class V4DefaultersTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_grants_keep_existing_role_actions_and_add_overdue_without_reports(): void
    {
        $school = $this->school();
        $this->module($school, 'finance_posting', true);
        $roles = [
            'admin' => ['post', 'reverse', 'periods', 'audit'],
            'accountant' => ['post', 'reverse', 'audit'],
            'teacher' => [],
        ];
        foreach ($roles as $role => $legacy) {
            $permissions = array_map(fn ($grant) => match ($grant) {
                'post', 'reverse' => "fees.receipt.$grant",
                'periods' => 'fees.period.manage',
                'audit' => 'fees.audit.view',
            }, $legacy);
            $viewer = $this->member($school, $role, [...$permissions, 'fees.view', 'fees.reconciliation.view']);
            $this->assertSame([...$legacy, 'overdue'], $this->grants($viewer, $school));
            $this->assertSame($legacy, $this->grants($this->member($school, $role, $permissions), $school));
        }
        foreach ([false, true] as $posting) {
            $this->module($school, 'finance_posting', $posting);
            config(['finance_reporting.operational.writes_enabled' => ! $posting]);
            $viewer = $this->member($school, 'accountant', ['fees.view', 'fees.receipt.post', 'fees.receipt.reverse']);
            $this->assertSame(['overdue'], $this->grants($viewer, $school));
        }
    }

    public function test_direct_access_requires_identity_branch_fees_permission_and_finance(): void
    {
        $school = $this->school();
        $url = "/api/schools/{$school->id}/v4-defaulters";
        $this->getJson($url)->assertUnauthorized();
        $other = $this->member(School::factory()->create(), 'teacher', ['fees.view']);
        $this->assertSame([], $this->grants($other, $school));
        $this->actingAs($other)->getJson($url)->assertNotFound();
        foreach (['student' => ['fees.view'], 'teacher' => []] as $role => $permissions) {
            $user = $this->member($school, $role, $permissions);
            $this->assertSame([], $this->grants($user, $school));
            $this->actingAs($user)->getJson($url)->assertForbidden();
        }
        $user = $this->member($school, 'teacher', ['fees.view']);
        $this->actingAs($user)->getJson($url)->assertOk()->assertJsonPath('currency', 'PKR');
        $this->getJson($url.'?as_of=2999-01-01')->assertUnprocessable();
        $this->module($school, 'finance', false);
        $this->assertSame([], $this->grants($user, $school));
        $this->getJson($url)->assertForbidden();
        $this->module($school, 'finance', true);
        $this->module($school, 'fees', false);
        $this->getJson($url)->assertForbidden();
    }

    public function test_due_boundary_grouping_discount_and_pagination_are_read_only(): void
    {
        $school = $this->school();
        $this->actingAs($this->member($school, 'teacher', ['fees.view']));
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $person = $this->pupil($school, 'FIRST', '<script>alert(1)</script>');
        $this->charge($school, $person, '2026-12-14', '19.99', 1, extra: ['gross_amount' => '25.00', 'discount_amount' => '5.01']);
        $this->charge($school, $person, '2026-09-30', '10.02', 2);
        $this->charge($school, $person, '2026-12-15', '20.00', 3);
        $this->charge($school, $person, '2026-12-13', '0.00', 4);
        $this->charge($school, $person, '2026-12-13', '20.00', 5, extra: ['status' => 'voided']);
        for ($i = 0; $i < 50; $i++) {
            $pupil = $this->pupil($school, "OTHER-$i", 'Other');
            $this->charge($school, $pupil, '2026-11-01', '1.00', 1);
        }

        $url = "/api/schools/{$school->id}/v4-defaulters";
        $this->getJson($url)->assertOk()->assertJsonPath('as_of', '2026-12-15')->assertJsonPath('total', 51)
            ->assertJsonPath('data.0.admission_number', 'FIRST')->assertJsonPath('data.0.overdue_minor', 3001)
            ->assertJsonPath('data.0.oldest_due_date', '2026-09-30')->assertJsonCount(2, 'data.0.charges')
            ->assertJsonPath('data.0.student_name', '<script>alert(1)</script> Example')
            ->assertJsonCount(50, 'data')->assertJsonMissingPath('missing_due_date_count');
        $this->getJson($url)->assertDontSee('<script>alert(1)</script>', false);
        $this->getJson($url.'?sort=name')->assertOk()->assertJsonPath('data.0.admission_number', 'FIRST');
        $this->getJson($url.'?sort=oldest')->assertOk()->assertJsonPath('data.0.admission_number', 'FIRST');
        $this->getJson($url.'?page=2')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($url.'?age=over60&sort=oldest')->assertOk()->assertJsonPath('total', 1);
        $this->getJson($url.'?age=31-60&sort=name')->assertOk()->assertJsonPath('total', 50);
        $this->getJson($url.'?age=1-30')->assertOk()->assertJsonPath('total', 0);
        $this->assertDatabaseCount('student_fee_charges', 55);
        $this->assertDatabaseCount('posted_family_receipts', 0);
        $this->assertDatabaseCount('branch_audit_entries', 0);
    }

    public function test_past_balances_use_effective_allocations_and_reversals(): void
    {
        $school = $this->school();
        $user = $this->member($school, 'teacher', ['fees.view']);
        $this->actingAs($user);
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $person = $this->pupil($school, 'R37', 'Synthetic');
        $scope = ['school_id' => $school->id];
        $period = DB::table('branch_accounting_periods')->insertGetId($scope + [
            'month' => '2026-12', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31',
        ]);
        $entry = $scope + ['actor_id' => $user->id, 'currency' => 'PKR', 'period_id' => $period];
        foreach ([500, 2000, 2100, 2000] as $offset => $paid) {
            $charge = $this->charge($school, $person, '2026-12-01', '20.00', $offset + 1);
            $receipt = DB::table('posted_family_receipts')->insertGetId($entry + [
                'amount_minor' => $paid, 'received_on' => '2026-12-05', 'posted_at' => '2026-12-05 10:00:00',
                'accounting_date' => '2026-12-05',
            ]);
            DB::table('posted_family_receipt_allocations')->insert($scope + [
                'receipt_id' => $receipt, 'charge_id' => $charge, 'amount_minor' => $paid,
            ]);
            if ($offset === 3) {
                DB::table('family_receipt_reversals')->insert($entry + [
                    'receipt_id' => $receipt, 'amount_minor' => $paid, 'reason_code' => 'duplicate',
                    'reversed_on' => '2026-12-10', 'recorded_at' => '2026-12-10 10:00:00', 'accounting_date' => '2026-12-10',
                ]);
            }
        }
        $url = "/api/schools/{$school->id}/v4-defaulters?as_of=";
        foreach (['2026-12-04' => 8000, '2026-12-05' => 1500, '2026-12-09' => 1500, '2026-12-10' => 3500] as $date => $balance) {
            $this->getJson($url.$date)->assertOk()->assertJsonPath('data.0.overdue_minor', $balance);
        }
        $this->assertDatabaseCount('posted_family_receipts', 4);
        $this->assertDatabaseCount('family_receipt_reversals', 1);
    }

    private function pupil(School $school, string $admission, string $name): int
    {
        return DB::table('students')->insertGetId([
            'school_id' => $school->id, 'first_name' => $name, 'last_name' => 'Example', 'admission_number' => $admission,
        ]);
    }

    private function charge(School $school, int $pupil, string $due, string $amount, int $type, array $extra = []): int
    {
        $scope = ['school_id' => $school->id];
        $session = DB::table('school_sessions')->where($scope)->value('id') ?? DB::table('school_sessions')->insertGetId($scope + [
            'title' => 'Synthetic session', 'starts_on' => '2026-01-01', 'ends_on' => '2027-01-01',
        ]);
        $group = DB::table('fee_groups')->where($scope)->value('id') ?? DB::table('fee_groups')->insertGetId($scope + ['title' => 'Group']);
        $type = DB::table('fee_types')->where($scope + ['title' => "Tuition $type"])->value('id')
            ?? DB::table('fee_types')->insertGetId($scope + ['title' => "Tuition $type"]);
        $masterKey = $scope + ['school_session_id' => $session, 'fee_group_id' => $group, 'fee_type_id' => $type, 'billing_month' => '2026-09'];
        $master = DB::table('fee_masters')->where($masterKey)->value('id')
            ?? DB::table('fee_masters')->insertGetId($masterKey + ['amount' => '20.00', 'due_date' => $due]);

        return DB::table('student_fee_charges')->insertGetId($extra + $scope + [
            'student_id' => $pupil, 'fee_master_id' => $master, 'school_session_id' => $session,
            'billing_month' => '2026-09', 'due_date' => $due, 'amount' => $amount,
        ]);
    }

    private function school(): School
    {
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => [
            'enabled' => true, 'branch_id' => null, 'currency' => 'PKR', 'writes_enabled' => true,
        ]]);
        $school = School::factory()->create();
        $this->module($school, 'finance', true);

        return $school;
    }

    private function member(School $school, string $role, array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $school->users()->attach($user, ['role' => $role]);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);
        $user->givePermissionTo(...$permissions)->unsetRelation('permissions');
        $registrar->setPermissionsTeamId(null);

        return $user;
    }

    private function module(School $school, string $slug, bool $enabled): void
    {
        DB::table('school_modules')->updateOrInsert([
            'school_id' => $school->id, 'module_id' => DB::table('modules')->where('slug', $slug)->value('id'),
        ], ['is_enabled' => $enabled]);
    }

    private function grants(User $user, School $school): array
    {
        return app(PostedFamilyReceiptController::class)->workspaceGrants($user, $school, app(BranchModules::class));
    }
}
