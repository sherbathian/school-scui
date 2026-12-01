<?php

namespace Tests\Feature;

use App\Models\FeeMaster;
use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolSession;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\BranchAccountingPeriods;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StudentFeeDiscountAtChargeCreationTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('discountCases')]
    public function test_new_charge_records_gross_discount_and_net(array $rules, string $gross, string $net, string $discount): void
    {
        [$school, $student, $master] = $this->fixture($gross);
        foreach ($rules as [$type, $value]) {
            $this->discount($school, $student, $type, $value);
        }

        $this->assign($school, $student, $master)->assertJsonPath('data.assigned', 1);
        $charge = $student->feeCharges()->sole();
        $this->assertSame($net, $charge->amount);
        $this->assertSame($gross, $charge->gross_amount);
        $this->assertSame($discount, $charge->discount_amount);
    }

    public static function discountCases(): array
    {
        return [
            'none' => [[], '100.00', '100.00', '0.00'],
            'fixed' => [[['fixed', '15.25']], '100.00', '84.75', '15.25'],
            'percentage' => [[['percentage', '25.00']], '100.00', '75.00', '25.00'],
            'fixed first and compounded percentages' => [[['percentage', '10.00'], ['fixed', '20.00'], ['percentage', '25.00']], '100.00', '54.00', '46.00'],
            'round net half up once' => [[['percentage', '50.00'], ['percentage', '50.00']], '0.01', '0.00', '0.01'],
            'round a half minor unit up' => [[['percentage', '50.00']], '0.01', '0.01', '0.00'],
            'floor at zero' => [[['fixed', '200.00'], ['percentage', '25.00']], '100.00', '0.00', '100.00'],
        ];
    }

    public function test_other_students_branches_sessions_and_inactive_discounts_are_ignored(): void
    {
        [$school, $student, $master] = $this->fixture();
        $otherStudent = Student::factory()->for($school)->create();
        $otherSchool = School::factory()->create();
        $this->discount($school, $otherStudent, 'fixed', '99.00');
        $this->discount($otherSchool, Student::factory()->for($otherSchool)->create(), 'fixed', '98.00');
        $this->discount($school, $student, 'fixed', '2.00', ['ends_on' => '2026-11-30']);
        $this->discount($school, $student, 'fixed', '3.00', ['starts_on' => '2026-12-02']);
        $otherSession = SchoolSession::factory()->for($school)->create(['is_current' => false]);
        $this->discount($school, $student, 'fixed', '4.00', ['school_session_id' => $otherSession->id]);
        $rule = $this->discount($school, $student, 'fixed', '15.00', [
            'school_session_id' => $master->school_session_id, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-01',
        ]);
        DB::table('student_fee_discounts')->insert(['school_id' => $school->id, 'student_id' => $student->id, 'fee_discount_id' => $rule]);

        $this->assign($school, $student, $master);
        $this->assertSame('85.00', $student->feeCharges()->sole()->amount);
    }

    public function test_retry_preserves_the_charge_and_journals_only_the_original_net(): void
    {
        [$school, $student, $master, $admin] = $this->fixture();
        config(['billing.receipt_pilot' => ['branch_id' => $school->id, 'currency' => 'PKR']]);
        $calendar = app(BranchAccountingPeriods::class);
        $calendar->configureTimezone($school->id, 'Asia/Karachi');
        $calendar->open($admin->id, $school->id, '2026-12');
        $rule = $this->discount($school, $student, 'fixed', '15.25');
        $this->assign($school, $student, $master)->assertJsonPath('data.assigned', 1);
        $charge = $student->feeCharges()->sole();
        $this->assertSame('84.75', $charge->amount);

        DB::table('fee_discounts')->where('id', $rule)->update(['value' => '80.00']);
        $this->assign($school, $student, $master)->assertJsonPath('data.already_assigned', 1);
        $this->assertSame($charge->getAttributes(), $student->feeCharges()->sole()->getAttributes());
        $entry = DB::table('branch_journal_entries')->where('school_id', $school->id)->where('source_key', "fee-charge:{$charge->id}")->sole();
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry->id, 'account' => 'student_receivables', 'amount_minor' => 8475]);
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry->id, 'account' => 'fee_income', 'amount_minor' => -8475]);
        $this->assertSame(0, (int) DB::table('branch_journal_lines')->where('entry_id', $entry->id)->sum('amount_minor'));
        $this->assertDatabaseCount('branch_journal_entries', 1);
    }

    public function test_existing_charge_is_untouched_and_reads_gross_as_net(): void
    {
        [$school, $student, $master] = $this->fixture();
        $charge = $this->existingCharge($school, $student, $master);
        $this->discount($school, $student, 'fixed', '15.25');
        $this->assign($school, $student, $master)->assertJsonPath('data.already_assigned', 1);
        $this->assertSame($charge->getAttributes(), $student->feeCharges()->sole()->getAttributes());
        $this->assertSame('60.00', $charge->fresh()->gross_amount);
        $this->assertNull($charge->fresh()->getRawOriginal('gross_amount'));
        $this->assertSame('0.00', $charge->fresh()->discount_amount);
    }

    public function test_migration_rolls_back_and_reapplies_without_changing_legacy_amounts(): void
    {
        $file = database_path('migrations/2026_12_02_000000_add_gross_and_discount_to_student_fee_charges.php');
        $this->assertFileExists($file);
        $migration = require $file;
        config(['database.connections.r32_migration' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        $connection = DB::connection('r32_migration');
        $schema = $connection->getSchemaBuilder();
        $previous = Schema::getFacadeRoot();
        Schema::swap($schema);

        try {
            $schema->create('student_fee_charges', function (Blueprint $table): void {
                $table->id();
                $table->decimal('amount', 12, 2);
            });
            $legacy = $connection->table('student_fee_charges');
            $legacy->insert(['id' => 1, 'amount' => '60.00']);
            $migration->up();
            $this->assertNull($legacy->first()->gross_amount);
            $this->assertSame(0, (int) $legacy->first()->discount_amount);
            $migration->down();
            $this->assertSame(['id', 'amount'], $schema->getColumnListing('student_fee_charges'));
            $migration->up();
            $this->assertSame(60, (int) $legacy->first()->amount);
            $this->assertNull($legacy->first()->gross_amount);
            $this->assertSame(0, (int) $legacy->first()->discount_amount);
        } finally {
            Schema::swap($previous);
            DB::purge('r32_migration');
        }
    }

    private function fixture(string $gross = '100.00'): array
    {
        $this->travelTo(now()->setDate(2026, 12, 1)->setTime(12, 0));
        $school = School::factory()->create();
        $admin = User::factory()->create();
        $admin->schools()->attach($school, ['role' => 'school_admin']);
        $this->actingAs($admin, 'sanctum');
        $session = SchoolSession::factory()->for($school)->create([
            'is_current' => true, 'starts_on' => '2026-08-01', 'ends_on' => '2027-06-30',
        ]);
        $grade = Grade::factory()->for($school)->create();
        $section = Section::factory()->for($school)->create();
        $grade->sections()->syncWithPivotValues([$section->id], ['school_id' => $school->id]);
        $student = Student::factory()->for($school)->create(['status' => 'active']);
        $student->enrollments()->create([
            'school_id' => $school->id, 'grade_id' => $grade->id, 'section_id' => $section->id,
            'academic_year' => '2026-2027', 'status' => 'active', 'enrolled_on' => '2026-08-01',
        ]);
        $master = $school->feeMasters()->create([
            'school_session_id' => $session->id,
            'fee_group_id' => $school->feeGroups()->create(['title' => 'Primary', 'allows_discount' => true])->id,
            'fee_type_id' => $school->feeTypes()->create(['title' => 'Tuition'])->id,
            'billing_month' => '2026-12', 'due_date' => '2026-12-10', 'amount' => $gross,
        ]);

        return [$school, $student, $master, $admin];
    }

    private function discount(School $school, Student $student, string $type, string $value, array $scope = []): int
    {
        $rule = $school->feeDiscounts()->create([
            'title' => 'Discount '.($school->feeDiscounts()->count() + 1), 'discount_type' => $type, 'value' => $value,
        ]);
        DB::table('student_fee_discounts')->insert($scope + [
            'school_id' => $school->id, 'student_id' => $student->id, 'fee_discount_id' => $rule->id,
        ]);

        return $rule->id;
    }

    private function assign(School $school, Student $student, FeeMaster $master)
    {
        return $this->postJson("/api/schools/{$school->id}/fee-masters/{$master->id}/assignments", ['student_ids' => [$student->id]])->assertOk();
    }

    private function existingCharge(School $school, Student $student, FeeMaster $master)
    {
        return $student->feeCharges()->create([
            'school_id' => $school->id, 'fee_master_id' => $master->id, 'school_session_id' => $master->school_session_id,
            'billing_month' => '2026-12', 'due_date' => '2026-12-10', 'amount' => '60.00', 'status' => 'open',
        ])->fresh();
    }
}
