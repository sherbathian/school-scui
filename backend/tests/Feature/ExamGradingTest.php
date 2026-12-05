<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CalculateExamGrade;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamGradingTest extends TestCase
{
    use RefreshDatabase;

    public function test_scale_boundaries_and_half_up_rounding(): void
    {
        foreach ([['90.00', 'A+', '89.99', 'A'], ['80.00', 'A', '79.99', 'B'], ['70.00', 'B', '69.99', 'C'],
            ['60.00', 'C', '59.99', 'D'], ['50.00', 'D', '49.99', 'E'], ['40.00', 'E', '39.99', 'F']] as [$at, $grade, $below, $lower]) {
            $this->assertSame($grade, CalculateExamGrade::subject($at, false, 100)['grade']);
            $this->assertSame($lower, CalculateExamGrade::subject($below, false, 100)['grade']);
        }
        foreach ([['1', 3, '33.33', 'F', false], ['2', 3, '66.67', 'C', true], ['179.99', 200, '90.00', 'A+', true],
            ['79.99', 200, '40.00', 'E', true], ['39.99', 100, '39.99', 'F', false], ['40.00', 100, '40.00', 'E', true],
            ['0.90', 1, '90.00', 'A+', true], ['999.99', 1000, '100.00', 'A+', true], ['0', 1000, '0.00', 'F', false]] as [$marks, $max, $percent, $grade, $passed]) {
            $this->assertSame(['state' => 'scored', 'percentage' => $percent, 'grade' => $grade, 'passed' => $passed],
                CalculateExamGrade::subject($marks, false, $max));
        }
        $this->assertSame('Custom', CalculateExamGrade::subject('1', false, 1, [
            'bands' => ['Custom' => 0], 'pass_percent' => 10000,
        ])['grade']);
    }

    public function test_totals_distinguish_absence_and_incomplete_marks_and_require_every_subject_to_pass(): void
    {
        $scored = $this->subject('998.50', false, 1000);
        $failed = $this->subject('1', false, 10);
        $absent = $this->subject(null, true, 20);
        $blank = $this->subject(null, false, 40);
        $this->assertSame(['state' => 'absent', 'percentage' => null, 'grade' => null, 'passed' => false], CalculateExamGrade::subject(null, true, 20));
        $this->assertSame(['state' => 'not_entered', 'percentage' => null, 'grade' => null, 'passed' => null], CalculateExamGrade::subject(null, false, 40));
        $this->assertSame(['total_marks' => '998.50', 'total_maximum' => 1020, 'percentage' => null, 'grade' => null,
            'result' => 'incomplete', 'provisional' => true], CalculateExamGrade::overall([$scored, $absent, $blank]));
        $this->assertSame('fail', CalculateExamGrade::overall([$scored, $absent])['result']);
        $this->assertSame('A+', CalculateExamGrade::overall([$scored, $failed])['grade']);
        $this->assertSame('fail', CalculateExamGrade::overall([$scored, $failed])['result']);
        $this->assertSame('pass', CalculateExamGrade::overall([$scored])['result']);
        $this->assertSame(['total_marks' => '0.00', 'total_maximum' => 20, 'percentage' => '0.00', 'grade' => 'F',
            'result' => 'fail', 'provisional' => false], CalculateExamGrade::overall([$absent]));
    }

    public function test_saved_preview_extends_the_register_and_results_share_the_roster_without_writing(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $this->actingAs($this->admin($school));
        $rows[0]['marks'] = '90.00';
        $this->putJson($marks, $selection + ['records' => $rows])->assertNoContent();
        $rows[0]['marks'] = '159.99';
        $this->putJson($marks, array_replace($selection, ['subject_id' => $other]) + ['records' => $rows])->assertNoContent();
        $register = $this->getJson($marks.'?'.http_build_query($selection))->assertOk()
            ->assertJsonPath('data.preview', true)
            ->assertJsonPath('data.students.0.marks', '90.00')
            ->assertJsonPath('data.students.0.grade', 'A+')
            ->assertJsonPath('data.students.1.state', 'absent')->assertJsonPath('data.students.1.is_absent', true)
            ->assertJsonPath('data.students.2.state', 'not_entered')->assertJsonPath('data.students.2.updated_at', null)->json('data');
        $this->assertSame(CalculateExamGrade::legend(), $register['scale']);
        $this->assertEqualsCanonicalizing(['student_id', 'enrollment_id', 'admission_number', 'name', 'marks', 'is_absent',
            'updated_at', 'state', 'percentage', 'grade', 'passed'], array_keys($register['students'][0]));
        $results = substr($marks, 0, -5).'results';
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson($results.'?'.http_build_query($selection))->assertOk()
            ->assertJsonPath('data.archived', false)->assertJsonPath('data.preview', true)
            ->assertJsonCount(2, 'data.students.0.subjects')
            ->assertJsonPath('data.students.0.overall.percentage', '83.33')
            ->assertJsonPath('data.students.0.overall.result', 'pass')
            ->assertJsonPath('data.students.1.overall.result', 'fail')
            ->assertJsonPath('data.students.2.overall.result', 'incomplete');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn ($query) => preg_match('/^\s*(insert|update|delete|replace)\b/i', $query['query']) === 1));
        $this->assertDatabaseCount('exam_marks', 4);
        $this->assertSame(array_column($register['students'], 'student_id'), array_column($response->json('data.students'), 'student_id'));
        $this->postJson(substr($marks, 0, -5).'archive')->assertNoContent();
        $this->getJson($results.'?'.http_build_query($selection))->assertOk()->assertJsonPath('data.archived', true);
    }

    public function test_results_enforce_branch_module_role_and_selection(): void
    {
        [$school, $marks, $selection] = $this->register();
        $url = substr($marks, 0, -5).'results';
        $read = fn (array $filters = []) => $url.'?'.http_build_query($filters + $selection);
        $this->getJson($read())->assertUnauthorized();
        foreach (['admin', 'teacher', 'owner', 'group_admin', 'account', 'student'] as $role) {
            $this->actingAs($this->admin($school, $role))->getJson($read())
                ->assertStatus(in_array($role, ['teacher', 'account', 'student'], true) ? 403 : 200);
        }
        $foreign = School::factory()->create();
        $this->actingAs($this->admin($foreign))->getJson($read())->assertNotFound();
        $this->actingAs($this->admin($school))->getJson($read(['grade_id' => 9999]))->assertNotFound();
        $section = DB::table('sections')->insertGetId(['school_id' => $school->id, 'title' => 'Unlinked']);
        $this->getJson($read(['section_id' => $section]))->assertNotFound();
        [, $foreignMarks] = $this->register();
        $foreignExam = basename(dirname($foreignMarks));
        $this->getJson("/api/schools/{$school->id}/exams/$foreignExam/results?".http_build_query($selection))->assertNotFound();
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'exams')->value('id')]);
        $this->getJson($read())->assertForbidden();
    }

    private function subject(?string $marks, bool $absent, int $maximum): array
    {
        return ['marks' => $marks, 'max_marks' => $maximum] + CalculateExamGrade::subject($marks, $absent, $maximum);
    }

    private function register(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $branch = ['school_id' => $school->id];
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Demo']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Math']);
        $other = DB::table('subjects')->insertGetId($branch + ['title' => 'English']);
        $selection = ['grade_id' => $grade, 'section_id' => $section, 'subject_id' => $subject];
        DB::table('grade_section')->insert($branch + ['grade_id' => $grade, 'section_id' => $section]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $other]);
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => 'Demo', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $exam = DB::table('exams')->insertGetId($branch + [
            'school_session_id' => $session, 'name' => 'Demo', 'created_by_user_id' => $this->admin($school)->id,
        ]);
        foreach ([$subject => 100, $other => 200] as $id => $maximum) {
            DB::table('exam_subjects')->insert($branch + ['exam_id' => $exam, 'grade_id' => $grade, 'subject_id' => $id, 'max_marks' => $maximum]);
        }
        $rows = [];
        foreach (range(1, 3) as $number) {
            $student = Student::factory()->create($branch + ['admission_number' => (string) $number]);
            $enrollment = DB::table('enrollments')->insertGetId($branch + [
                'student_id' => $student->id, 'grade_id' => $grade, 'section_id' => $section,
                'academic_year' => '2026-2027', 'enrolled_on' => today()->toDateString(),
            ]);
            $rows[] = ['student_id' => $student->id, 'enrollment_id' => $enrollment, 'marks' => $number === 1 ? '0' : null, 'is_absent' => $number === 2];
        }

        return [$school, "/api/schools/{$school->id}/exams/$exam/marks", $selection, $rows, $other];
    }

    private function admin(School $school, string $role = 'admin'): User
    {
        $user = User::factory()->create(['is_active' => true]);
        if (in_array($role, ['owner', 'group_admin', 'group_accountant', 'group_viewer'], true)) {
            DB::table('school_group_user')->insert([
                'school_group_id' => $school->group_id, 'user_id' => $user->id, 'role' => $role, 'is_active' => true,
            ]);

            return $user;
        }
        $this->assign($school, $user, $role);

        return $user;
    }

    private function assign(School $school, User $user, string $role): void
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
    }
}
