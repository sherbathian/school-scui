<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegacyBillingFreezeTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026-2027';

    public static function writes(): array
    {
        $actions = ['issue', 'import invoice', 'void', 'pay', 'import payment',
            'create type', 'import type', 'update type', 'archive type'];

        $cases = [];
        foreach ($actions as $action) {
            $cases[$action] = [$action];
        }

        return $cases;
    }

    #[DataProvider('writes')]
    public function test_frozen_requests_are_refused_without_changing_legacy_rows(string $action): void
    {
        $school = $this->branch(finance: true, posting: true);
        $before = $this->legacyRows();

        $this->write($school, $action)->assertConflict()->assertJsonPath('message',
            'This branch uses v4 finance. Legacy billing writes are disabled.');

        $this->assertSame($before, $this->legacyRows());
    }

    public static function unfrozenModes(): array
    {
        return [
            'read-only finance' => [true, false, true],
            'server writes paused' => [true, true, false],
            'other branch only' => [false, false, true],
        ];
    }

    #[DataProvider('unfrozenModes')]
    public function test_unfrozen_branch_can_issue_pay_void_and_manage_fee_types(bool $finance, bool $posting, bool $writes): void
    {
        $school = $this->branch($finance, $posting, $writes);
        $other = School::factory()->create();
        $this->enable($other, 'finance', 'finance_posting');
        $this->write($school, 'issue')->assertCreated();
        $this->write($school, 'import payment')->assertOk();
        $this->write($school, 'void')->assertNoContent();
        $this->write($school, 'import type')->assertCreated();
        $this->write($school, 'update type')->assertOk();
        $this->write($school, 'archive type')->assertNoContent();
        $this->assertDatabaseCount('fee_payments', 2);
    }

    public function test_frozen_branch_can_read_invoice_payment_and_fee_type_export_data(): void
    {
        $school = $this->branch(finance: true, posting: true);
        $before = $this->legacyRows();
        $base = "/api/schools/$school";
        $query = '?academic_year='.self::YEAR.'&historical=1';

        $this->getJson("$base/fee-invoices".$query)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonFragment(['reference' => 'existing-payment']);
        $this->getJson("$base/legacy-fee-types".$query)->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame($before, $this->legacyRows());
    }

    private function write(int $school, string $action): \Illuminate\Testing\TestResponse
    {
        $base = "/api/schools/$school";
        $invoice = ['student_id' => 1, 'fee_type_id' => 2, 'academic_year' => self::YEAR];
        $fee = ['title' => 'New fee', 'academic_year' => self::YEAR, 'amount' => '50.00'];

        return match ($action) {
            'issue' => $this->postJson("$base/fee-invoices", $invoice),
            'import invoice' => $this->postJson("$base/fee-invoices", $invoice + ['historical' => true, 'import_amount' => '75.00']),
            'void' => $this->deleteJson("$base/fee-invoices/2"),
            'pay' => $this->postJson("$base/fee-invoices/1/payments", ['amount' => '10.00']),
            'import payment' => $this->postJson("$base/fee-invoices/1/payments", ['amount' => '10.00', 'csv_import' => true, 'reference' => 'csv-payment']),
            'create type' => $this->postJson("$base/legacy-fee-types", $fee),
            'import type' => $this->postJson("$base/legacy-fee-types", $fee + ['historical' => true]),
            'update type' => $this->patchJson("$base/legacy-fee-types/1", ['amount' => '60.00']),
            'archive type' => $this->deleteJson("$base/legacy-fee-types/1"),
        };
    }

    private function branch(bool $finance, bool $posting, bool $writes = true): int
    {
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => [
            'enabled' => true, 'branch_id' => null, 'currency' => 'PKR', 'writes_enabled' => $writes,
        ]]);
        $this->actingAs(User::factory()->create(['is_active' => true, 'is_super_admin' => true]));
        $school = School::factory()->create();
        if ($finance) {
            $this->enable($school, 'finance');
        }
        if ($posting) {
            $this->enable($school, 'finance_posting');
        }

        $scope = ['school_id' => $school->id];
        DB::table('school_sessions')->insert($scope + [
            'title' => self::YEAR, 'starts_on' => '2026-01-01', 'ends_on' => '2027-01-01', 'is_current' => true,
        ]);
        $grade = DB::table('grades')->insertGetId($scope + ['title' => 'Grade 1']);
        $section = DB::table('sections')->insertGetId($scope + ['title' => 'A']);
        DB::table('grade_section')->insert($scope + ['grade_id' => $grade, 'section_id' => $section]);
        foreach ([1, 2] as $id) {
            DB::table('students')->insert($scope + [
                'id' => $id, 'admission_number' => "R35-$id", 'first_name' => 'Synthetic', 'last_name' => "Student $id",
            ]);
            DB::table('enrollments')->insert($scope + [
                'student_id' => $id, 'grade_id' => $grade, 'section_id' => $section,
                'academic_year' => self::YEAR, 'enrolled_on' => '2026-01-01',
            ]);
            DB::table('legacy_fee_types')->insert($scope + [
                'id' => $id, 'title' => "Legacy fee $id", 'academic_year' => self::YEAR, 'amount_cents' => 5000,
            ]);
            DB::table('fee_invoices')->insert($scope + [
                'id' => $id, 'student_id' => $id, 'fee_type_id' => 1, 'academic_year' => self::YEAR,
                'description' => 'Legacy fee 1', 'amount_cents' => 5000,
            ]);
        }
        DB::table('fee_payments')->insert($scope + [
            'fee_invoice_id' => 1, 'amount_cents' => 1000, 'paid_on' => '2026-01-01', 'reference' => 'existing-payment',
        ]);

        return $school->id;
    }

    private function enable(School $school, string ...$slugs): void
    {
        foreach (DB::table('modules')->whereIn('slug', $slugs)->pluck('id') as $module) {
            DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => true]);
        }
    }

    private function legacyRows(): array
    {
        return array_map(fn (string $table): string => DB::table($table)->orderBy('id')->get()->toJson(),
            ['legacy_fee_types', 'fee_invoices', 'fee_payments']);
    }
}
