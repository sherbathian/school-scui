<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class V4DefaultersReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_format_requires_the_full_report_and_finance_access(): void
    {
        $school = $this->branch();
        $paths = ["/admin/reports/{$school->id}?report=v4-overdue", "/admin/reports/{$school->id}/v4-overdue/csv",
            "/admin/reports/{$school->id}/v4-overdue/print"];
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect();
        }
        foreach ([
            [$school, 'admin', ['fees.view']],
            [$school, 'admin', ['reports.view']],
            [$school, 'teacher', ['fees.view', 'reports.view']],
            [$school, 'student', ['fees.view', 'reports.view']],
            [School::factory()->create(), 'admin', ['fees.view', 'reports.view']],
        ] as [$membership, $role, $permissions]) {
            $this->actingAs($this->member($membership, $role, $permissions));
            foreach ($paths as $path) {
                $this->get($path)->assertForbidden();
            }
        }
        $this->actingAs($this->member($school, 'admin', ['fees.view', 'reports.view']));
        foreach (['reports', 'fees', 'finance'] as $slug) {
            $this->switch($school, $slug, false);
            foreach ($paths as $path) {
                $this->get($path)->assertForbidden();
            }
            $this->switch($school, $slug, true);
        }
        $this->withoutVite();
        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_screen_csv_and_print_share_filtered_rows_and_class_totals(): void
    {
        $school = $this->branch();
        $user = $this->member($school, 'admin', ['fees.view', 'reports.view']);
        $this->actingAs($user)->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
        $scope = ['school_id' => $school->id];
        $guardian = DB::table('guardians')->insertGetId($scope + ['guardian_name' => 'Guardian <b>Example</b>', 'guardian_phone' => '03001234567']);
        $grade = DB::table('grades')->insertGetId($scope + ['title' => 'Grade 1']);
        $section = DB::table('sections')->insertGetId($scope + ['title' => 'A']);
        DB::table('grade_section')->insert($scope + ['grade_id' => $grade, 'section_id' => $section]);
        $session = DB::table('school_sessions')->insertGetId($scope + ['title' => 'Session', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31']);
        $group = DB::table('fee_groups')->insertGetId($scope + ['title' => 'Group']);
        $type = DB::table('fee_types')->insertGetId($scope + ['title' => 'Tuition']);
        $billing = $scope + ['school_session_id' => $session, 'billing_month' => '2026-10', 'due_date' => '2026-10-15', 'amount' => '25.01'];
        $master = DB::table('fee_masters')->insertGetId($billing + ['fee_group_id' => $group, 'fee_type_id' => $type]);
        foreach (['OLD' => '=علی', 'NEW' => 'Later'] as $number => $name) {
            $student = DB::table('students')->insertGetId($scope + [
                'guardian_id' => $guardian, 'admission_number' => $number, 'first_name' => $name, 'last_name' => 'Example',
            ]);
            DB::table('enrollments')->insert($scope + [
                'student_id' => $student, 'grade_id' => $grade, 'section_id' => $section,
                'academic_year' => '2026-2027', 'enrolled_on' => '2026-01-01',
            ]);
            DB::table('student_fee_charges')->insert(($number === 'NEW' ? ['due_date' => '2026-12-01'] : []) + $billing + [
                'student_id' => $student, 'fee_master_id' => $master,
            ]);
        }

        $query = "?as_of=2026-12-04&age=31-60&sort=name&grade=$grade&section=$section";
        $base = "/admin/reports/{$school->id}";
        $expected = $this->getJson("/api/schools/{$school->id}/v4-defaulters".$query)->assertOk()->json('data');
        $this->assertCount(1, $expected);
        $screen = $this->get($base.$query.'&report=v4-overdue')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Reports')->where('overdue.rows', $expected)->where('overdue.total_minor', 2501)
            ->where('overdue.by_class', [['class' => 'Grade 1', 'amount_minor' => 2501]])->where('overdue.student_count', 1));
        $screen->assertDontSee('03001234567');
        $print = $this->get($base.'/v4-overdue/print'.$query)->assertOk()->assertViewHas('overdue', fn ($data) =>
            $data['rows'] === $expected && $data['total_minor'] === 2501 && array_sum(array_column($data['by_class'], 'amount_minor')) === 2501);
        $print->assertSee('Guardian <b>Example</b>')->assertDontSee('Guardian <b>Example</b>', false)->assertDontSee('03001234567');
        $csv = $this->get($base.'/v4-overdue/csv'.$query)->assertOk()->assertDownload('overdue-balances-R37-2026-12-04.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, substr($csv, 3));
        rewind($stream);
        fgetcsv($stream, escape: '');
        $row = fgetcsv($stream, escape: '');
        $item = $expected[0];
        $this->assertSame(["'".$item['student_name'], $item['admission_number'], $item['class'], $item['section'],
            $item['guardian_name'], '25.01', $item['oldest_due_date'], (string) $item['days_overdue']], array_slice($row, 0, 8));
        $this->assertStringContainsString('Tuition', $row[8]);
        $this->assertFalse(fgetcsv($stream, escape: ''));
        fclose($stream);
        $this->assertStringNotContainsString('03001234567', $csv);
        $this->assertDatabaseCount('student_fee_charges', 2);
        $this->assertDatabaseCount('posted_family_receipts', 0);
        $this->assertDatabaseCount('branch_audit_entries', 0);
    }

    private function branch(): School
    {
        $this->app->instance('env', 'production');
        config(['finance_reporting.operational' => ['enabled' => true, 'currency' => 'PKR']]);
        $school = School::factory()->create(['branch_code' => 'R37']);
        foreach (['fees', 'reports', 'finance'] as $slug) {
            $this->switch($school, $slug, true);
        }

        return $school;
    }

    private function member(School $school, string $role, array $permissions): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $testRole = \Spatie\Permission\Models\Role::findOrCreate('r37-d-explicit-grants', 'web');
        $user->assignRole($testRole)->givePermissionTo(...$permissions)->unsetRelation('roles')->unsetRelation('permissions');
        setPermissionsTeamId(null);

        return $user;
    }

    private function switch(School $school, string $slug, bool $enabled): void
    {
        DB::table('school_modules')->updateOrInsert([
            'school_id' => $school->id, 'module_id' => DB::table('modules')->where('slug', $slug)->value('id'),
        ], ['is_enabled' => $enabled]);
    }
}
