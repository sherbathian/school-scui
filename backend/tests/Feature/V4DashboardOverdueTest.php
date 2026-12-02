<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolRoles;
use App\Services\V4OverdueBalances;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class V4DashboardOverdueTest extends TestCase
{
    use RefreshDatabase;

    public function test_cutover_cards_use_branch_date_and_v4_balances_without_legacy_queries(): void
    {
        $school = $this->branch();
        $this->travelTo(CarbonImmutable::parse('2026-11-30 20:00:00 UTC'));
        $admin = $this->member($school, 'admin');
        $scope = ['school_id' => $school->id];
        $student = Student::factory()->for($school)->create();
        $session = DB::table('school_sessions')->insertGetId($scope + ['title' => 'Session', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $group = DB::table('fee_groups')->insertGetId($scope + ['title' => 'Group']);
        $type = DB::table('fee_types')->insertGetId($scope + ['title' => 'Tuition']);
        $charge = $scope + ['school_session_id' => $session, 'billing_month' => '2026-11', 'due_date' => '2026-11-30', 'amount' => '1234.56'];
        $master = DB::table('fee_masters')->insertGetId($charge + ['fee_group_id' => $group, 'fee_type_id' => $type]);
        DB::table('student_fee_charges')->insert($charge + ['fee_master_id' => $master, 'student_id' => $student->id]);
        $legacy = DB::table('legacy_fee_types')->insertGetId($scope + ['title' => 'Legacy test fee', 'academic_year' => '2026-2027', 'amount_cents' => 1000]);
        $invoice = DB::table('fee_invoices')->insertGetId($scope + [
            'student_id' => $student->id, 'fee_type_id' => $legacy, 'academic_year' => '2026-2027', 'description' => 'Legacy test fee', 'amount_cents' => 1000,
        ]);
        DB::table('fee_payments')->insert($scope + ['fee_invoice_id' => $invoice, 'amount_cents' => 100, 'paid_on' => '2026-11-30']);
        $before = $this->legacyRows();
        $november = DB::table('branch_accounting_periods')->insertGetId($scope + ['month' => '2026-11', 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30']);
        $december = DB::table('branch_accounting_periods')->insertGetId($scope + ['month' => '2026-12', 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-31']);
        foreach ([['2026-11-30', 500, $november], ['2026-12-01', 1025, $december], ['2026-12-01', 500, $december], ['2026-12-01', 900, $december]] as $index => [$date, $amount, $period]) {
            $entry = $scope + ['actor_id' => $admin->id, 'currency' => 'PKR', 'period_id' => $period, 'accounting_date' => $date, 'amount_minor' => $amount];
            $receipt = DB::table('posted_family_receipts')->insertGetId($entry + ['received_on' => $date, 'posted_at' => "$date 12:00:00"]);
            if (in_array($index, [0, 2, 3], true)) {
                $reversalDate = $index === 3 ? '2026-12-02' : '2026-12-01';
                DB::table('family_receipt_reversals')->insert(['accounting_date' => $reversalDate, 'period_id' => $december] + $entry + [
                    'receipt_id' => $receipt, 'reason_code' => 'duplicate', 'reversed_on' => $reversalDate,
                    'recorded_at' => "$reversalDate 12:00:00",
                ]);
            }
        }

        $rows = app(V4OverdueBalances::class)->rowsForBranch($school->id, '2026-12-01', []);
        $this->assertSame(123456, $rows->sum('overdue_minor'));
        $this->assertCount(1, $rows);
        DB::enableQueryLog();
        try {
            $this->actingAs($admin)->get("/admin/dashboard/{$school->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('cards.Overdue (v4)', 'PKR 1,234.56 · 1 student')->where('cards.Collected this month (v4)', 'PKR 19.25')
                ->missing('cards.Unpaid fee invoices')->missing('cards.Fees received this month'));
            $this->assertEmpty(array_filter(DB::getQueryLog(), fn ($entry) => preg_match('/\bfee_(invoices|payments)\b/i', $entry['query'])));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertSame($before, $this->legacyRows());
    }

    public function test_staff_keep_exact_cutover_and_branch_access(): void
    {
        $school = $this->branch();
        $other = School::factory()->create();
        $url = "/admin/dashboard/{$school->id}";
        foreach (['admin', 'account', 'teacher'] as $role) {
            $this->actingAs($this->member($school, $role))->get($url)->assertOk()->assertInertia(fn (Assert $page) => $role === 'teacher'
                ? $page->missing('cards.Overdue (v4)')->missing('cards.Collected this month (v4)')
                : $page->where('cards.Overdue (v4)', 'PKR 0.00 · 0 students')->where('cards.Collected this month (v4)', 'PKR 0.00'));
        }
        $this->actingAs($this->member($other, 'admin'))->get($url)->assertNotFound();
    }

    public function test_students_lose_legacy_invoice_card_only_at_cutover(): void
    {
        $school = $this->branch();
        $other = School::factory()->create();
        foreach ([$school, $other] as $branch) {
            $student = Student::factory()->for($branch)->create();
            $this->actingAs($this->member($branch, 'student', $student->id))->get("/admin/dashboard/{$branch->id}")
                ->assertOk()->assertInertia(fn (Assert $page) => $branch->is($school)
                    ? $page->missing('cards.My unpaid fee invoices')->missing('cards.Overdue (v4)')
                    : $page->where('cards.My unpaid fee invoices', 0));
        }
    }

    public function test_read_only_paused_and_unconfigured_branches_keep_legacy_cards(): void
    {
        $school = $this->branch();
        $other = School::factory()->create();
        $url = "/admin/dashboard/{$school->id}";
        $legacy = fn (Assert $page) => $page->where('cards.Unpaid fee invoices', 0)
            ->where('cards.Fees received this month', 'PKR 0.00')->missing('cards.Overdue (v4)')->missing('cards.Collected this month (v4)');
        $this->actingAs($this->member($other, 'admin'))->get("/admin/dashboard/{$other->id}")->assertInertia($legacy);
        $this->actingAs($this->member($school, 'admin'));
        config(['finance_reporting.operational.writes_enabled' => false]);
        $this->get($url)->assertOk()->assertInertia($legacy);
        config(['finance_reporting.operational.writes_enabled' => true]);
        DB::table('school_modules')->where('school_id', $school->id)
            ->where('module_id', DB::table('modules')->where('slug', 'finance_posting')->value('id'))->update(['is_enabled' => false]);
        $this->get($url)->assertOk()->assertInertia($legacy);
    }

    private function branch(): School
    {
        $this->withoutVite();
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => ['enabled' => true, 'currency' => 'PKR', 'writes_enabled' => true]]);
        $school = School::factory()->create();
        foreach (DB::table('modules')->whereIn('slug', ['finance', 'finance_posting'])->pluck('id') as $module) {
            DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => true]);
        }

        return $school;
    }

    private function member(School $school, string $role, ?int $student = null): User
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true, 'student_id' => $student]);
        setPermissionsTeamId($school->id);
        $user->assignRole($role);
        setPermissionsTeamId(null);

        return $user;
    }

    private function legacyRows(): array
    {
        return array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), ['fee_invoices', 'fee_payments']);
    }
}
