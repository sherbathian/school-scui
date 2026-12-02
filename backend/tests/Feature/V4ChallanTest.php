<?php

namespace Tests\Feature;

use App\Models\Grade;
use App\Models\School;
use App\Models\SchoolSession;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\BranchAccountingPeriods;
use App\Services\PostFamilyReceipt;
use App\Services\ReverseFamilyReceipt;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class V4ChallanTest extends TestCase
{
    use RefreshDatabase;

    public function test_challan_prints_one_students_month_with_escaped_snapshot_amounts_and_no_writes(): void
    {
        [$branch, $student, $admin] = $this->fixture();
        $student->forceFill(['first_name' => '<b>Demo</b>', 'last_name' => 'Student'])->save();
        $this->charge($branch, $student, 'Tuition', ['gross_amount' => '100.00', 'discount_amount' => '15.25', 'amount' => '84.75']);
        $this->charge($branch, $student, 'Lab', ['amount' => '10.25']);
        $this->charge($branch, $student, 'Other month', ['billing_month' => '2026-11']);
        $this->charge($branch, $student, 'Voided fee', ['status' => 'void']);
        $this->charge($branch, $student, 'Cancelled fee', ['status' => 'cancelled']);
        $this->charge($branch, Student::factory()->for($branch)->create(), 'Other student');
        $url = $this->url($branch, $student);

        $writes = [];
        DB::listen(function ($query) use (&$writes): void {
            if (preg_match('/^\s*(insert|update|delete|replace)\b/i', $query->sql)) {
                $writes[] = $query->sql;
            }
        });
        $this->actingAs($admin);
        for ($print = 0; $print < 2; $print++) {
            $this->get($url)->assertOk()
                ->assertSeeText(['Demo School', 'North Campus', 'ADM-14', 'IFS-ADM-14-202612', 'Demo Grade', 'Demo Section',
                    'Demo Guardian', '2026-12-02', '2026-12-15', 'Tuition', 'Lab', 'PKR 100.00', 'PKR 15.25',
                    'PKR 84.75', 'PKR 10.25', 'PKR 95.00', 'Signature and stamp'])
                ->assertSeeText('Print or save PDF')
                ->assertSee('onclick="window.print()"', false)
                ->assertSee('&lt;b&gt;Demo&lt;/b&gt;', false)->assertDontSee('<b>Demo</b>', false)
                ->assertDontSeeText(['Other month', 'Other student', 'Voided fee', 'Cancelled fee', 'Paid', 'Remaining']);
        }
        $this->assertSame([], $writes);
        $this->assertDatabaseCount('student_fee_charges', 6);
        $this->assertDatabaseCount('branch_audit_entries', 0);
    }

    public function test_challan_denies_foreign_students_disabled_fees_unpermitted_users_and_students(): void
    {
        [$branch, $student, $admin] = $this->fixture();
        $this->charge($branch, $student, 'Tuition');
        [$foreignBranch, $foreignStudent] = $this->fixture();
        $this->charge($foreignBranch, $foreignStudent, 'Other branch');
        $this->actingAs($admin)->get($this->url($branch, $foreignStudent))->assertNotFound();
        $this->get($this->url($foreignBranch, $foreignStudent))->assertNotFound();
        foreach (['teacher', 'student'] as $role) {
            $this->actingAs($this->member($branch, $role))->get($this->url($branch, $student))->assertForbidden();
        }
        DB::table('school_modules')->insert(['school_id' => $branch->id,
            'module_id' => DB::table('modules')->where('slug', 'fees')->value('id'), 'is_enabled' => false]);
        $this->actingAs($admin)->get($this->url($branch, $student))->assertForbidden();
    }

    public function test_finance_challan_shows_effective_partial_payments_and_restores_balance_on_reversal(): void
    {
        [$branch, $student, $admin] = $this->fixture();
        $charge = $this->charge($branch, $student, 'Tuition', ['amount' => '84.75']);
        config(['billing.receipt_pilot' => ['branch_id' => $branch->id, 'currency' => 'PKR']]);
        $calendar = app(BranchAccountingPeriods::class);
        $calendar->configureTimezone($branch->id, 'Asia/Karachi');
        $calendar->open($admin->id, $branch->id, '2026-12');
        $receipt = app(PostFamilyReceipt::class)->post($admin->id, $branch->id, 'PKR', 'challan-receipt', '2026-12-02',
            2000, [$charge->id => 2000])['receipt_id'];
        $url = $this->url($branch, $student);
        $reader = $this->member($branch, 'account');
        $this->actingAs($reader)->get($url)->assertOk()
            ->assertSeeText(['Paid', 'Remaining', 'PKR 20.00', 'PKR 64.75']);
        app(ReverseFamilyReceipt::class)->reverse($admin->id, $branch->id, $receipt, 'challan-reversal', 'entry_error');
        $this->get($url)->assertOk()->assertSeeText(['Paid', 'Remaining', 'PKR 0.00', 'PKR 84.75'])
            ->assertDontSeeText(['PKR 20.00', 'PKR 64.75']);
    }

    public function test_reference_falls_back_to_student_id_when_branch_code_is_missing(): void
    {
        [$branch, $student, $admin] = $this->fixture();
        $branch->forceFill(['branch_code' => null])->save();
        $this->charge($branch, $student, 'Tuition');
        $this->actingAs($admin)->get($this->url($branch, $student))->assertOk()
            ->assertSeeText("{$student->id}-202612")->assertDontSeeText('IFS-ADM-14-202612');
    }

    private function fixture(): array
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 2)->setTime(10, 0));
        $school = School::factory()->create(['name' => 'Demo School', 'branch_name' => 'North Campus', 'branch_code' => 'IFS']);
        $guardian = $school->guardians()->create(['guardian_name' => 'Demo Guardian', 'is_guardian_other' => true]);
        $student = Student::factory()->for($school)->create(['admission_number' => 'ADM-14', 'guardian_id' => $guardian->id]);
        $session = SchoolSession::factory()->for($school)->create(['starts_on' => '2026-08-01', 'ends_on' => '2027-06-30']);
        $grade = Grade::factory()->for($school)->create(['title' => 'Demo Grade']);
        $section = Section::factory()->for($school)->create(['title' => 'Demo Section']);
        $grade->sections()->syncWithPivotValues([$section->id], ['school_id' => $school->id]);
        $student->enrollments()->create(['school_id' => $school->id, 'grade_id' => $grade->id, 'section_id' => $section->id,
            'enrolled_on' => '2026-08-01', 'academic_year' => '2026-2027', 'status' => 'active']);

        return [$school, $student, $this->member($school, 'school_admin'), $session];
    }

    private function charge(School $school, Student $student, string $title, array $overrides = [])
    {
        $session = $school->schoolSessions()->firstOrFail();
        $group = $school->feeGroups()->firstOrCreate(['title' => 'Standard']);
        $master = $school->feeMasters()->create([
            'school_session_id' => $session->id, 'fee_group_id' => $group->id,
            'fee_type_id' => $school->feeTypes()->create(['title' => $title])->id,
            'billing_month' => $overrides['billing_month'] ?? '2026-12', 'due_date' => '2026-12-15', 'amount' => '100.00',
        ]);

        return $student->feeCharges()->create($overrides + ['school_id' => $school->id, 'school_session_id' => $session->id,
            'fee_master_id' => $master->id, 'billing_month' => '2026-12', 'due_date' => '2026-12-15', 'amount' => '100.00']);
    }

    private function member(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        if ($role === 'account') {
            app(SchoolRoles::class)->ensureDefaults($school);
            setPermissionsTeamId($school->id);
            $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
            setPermissionsTeamId(0);
        }

        return $user;
    }

    private function url(School $branch, Student $student): string
    {
        return "/admin/branches/{$branch->id}/students/{$student->id}/challans/2026-12";
    }
}
