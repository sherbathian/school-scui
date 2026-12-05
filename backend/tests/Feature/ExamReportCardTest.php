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

class ExamReportCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_single_card_matches_results_and_escapes_print_content(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $this->actingAs($this->admin($school));
        $rows[0]['marks'] = '91.25';
        $rows[1]['marks'] = '35';
        $rows[1]['is_absent'] = false;
        $this->putJson($marks, $selection + ['records' => $rows])->assertNoContent();
        $rows[0]['marks'] = '183.25';
        $rows[1]['marks'] = '200';
        $this->putJson($marks, array_replace($selection, ['subject_id' => $other]) + ['records' => $rows])->assertNoContent();
        $url = $this->card($marks, $selection + ['student_id' => $rows[0]['student_id']]);
        $results = $this->getJson(substr($marks, 0, -5).'results?'.http_build_query($selection))->assertOk()->json('data');
        $result = $results['students'][0]['overall'];
        $response = $this->get($url)->assertOk()->assertSee('A4 portrait', false)->assertSee('DEMO')
            ->assertSee('<b>Demo School</b>')->assertSee('<b>Midterm</b>')->assertSee('<b>علی</b> Demo 1')
            ->assertSee('<b>Guardian</b>')->assertDontSee('<b>Guardian</b>', false)
            ->assertSee('Grade 4')->assertSee('Academic 2026–27')->assertSee('Math')->assertSee('English')
            ->assertSee('Class teacher')->assertSee('Principal')->assertSee($result['total_marks'])
            ->assertSee((string) $result['total_maximum'])->assertSee($result['percentage'].'%')->assertSee($result['grade'])
            ->assertSee(strtoupper($result['result']))->assertDontSee('Demo 2');
        $this->assertSame(2, substr_count($response->getContent(), 'PROVISIONAL, NOT RELEASED'));
        foreach (CalculateExamGrade::legend()['bands'] as $grade => $minimum) {
            $response->assertSee("$grade ≥ $minimum%");
        }
        $this->get($this->card($marks, $selection + ['student_id' => $rows[1]['student_id']]))->assertOk()->assertSee('78.33%')->assertSee('FAIL');
    }

    public function test_section_order_absence_incomplete_archived_and_read_only_print(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $this->actingAs($this->admin($school));
        $this->putJson($marks, $selection + ['records' => $rows])->assertNoContent();
        $this->putJson($marks, array_replace($selection, ['subject_id' => $other]) + ['records' => $rows])->assertNoContent();
        $this->postJson(substr($marks, 0, -5).'archive')->assertNoContent();
        $url = $this->card($marks, $selection);
        $audit = DB::table('branch_audit_entries')->count();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->get($url)->assertOk()->assertSeeInOrder(['Demo 1', 'Demo 2', 'Demo 3'])
            ->assertSee('page-break-before: always', false)->assertSee('Absent')
            ->assertSee('INCOMPLETE')->assertSee('Missing subjects')->assertSee('FAIL');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn ($query) => preg_match('/^\s*(insert|update|delete|replace)\b/i', $query['query']) === 1));
        $this->assertDatabaseCount('exam_marks', 4);
        $this->assertDatabaseCount('branch_audit_entries', $audit);
        $this->assertSame(3, substr_count($response->getContent(), 'class="report-card"'));
        $this->assertSame(6, substr_count($response->getContent(), 'PROVISIONAL, NOT RELEASED'));
        $this->get($this->card($marks, $selection + ['student_id' => $rows[1]['student_id']]))->assertOk()
            ->assertSee('0.00%')->assertSee('FAIL');
        $this->get($this->card($marks, $selection + ['student_id' => $rows[2]['student_id']]))->assertOk()
            ->assertSee('INCOMPLETE')->assertSee('Missing subjects: Math, English')->assertDontSee('0.00% ·');
    }

    public function test_print_access_and_selection_are_branch_scoped(): void
    {
        [$school, $marks, $selection, $rows] = $this->register();
        $url = $this->card($marks, $selection);
        $this->get($url)->assertRedirect();
        foreach (['admin', 'owner', 'group_admin', 'teacher', 'account', 'student'] as $role) {
            $this->actingAs($this->admin($school, $role))->get($url)
                ->assertStatus(in_array($role, ['teacher', 'account', 'student'], true) ? 403 : 200);
        }
        $this->actingAs($this->admin(School::factory()->create()))->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['is_active' => true, 'is_super_admin' => true]))->get($url)->assertNotFound();
        $this->actingAs($this->admin($school));
        [, $foreignMarks, , $foreignRows] = $this->register();
        $foreignExam = basename(dirname($foreignMarks));
        $this->get("/admin/branches/{$school->id}/exams/$foreignExam/report-cards?".http_build_query($selection))->assertNotFound();
        $this->get($this->card($marks, $selection + ['student_id' => $foreignRows[0]['student_id']]))->assertNotFound();
        $section = DB::table('sections')->insertGetId(['school_id' => $school->id, 'title' => 'B']);
        DB::table('grade_section')->insert(['school_id' => $school->id, 'grade_id' => $selection['grade_id'], 'section_id' => $section]);
        DB::table('enrollments')->where('id', $rows[0]['enrollment_id'])->update(['section_id' => $section]);
        $this->get($this->card($marks, $selection + ['student_id' => $rows[0]['student_id']]))->assertNotFound();
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'exams')->value('id')]);
        $this->get($url)->assertForbidden();
    }

    public function test_section_limit_applies_only_to_batch_prints(): void
    {
        [$school, $marks, $selection, $rows] = $this->register();
        $enrollments = Student::factory()->count(198)->create(['school_id' => $school->id])->map(fn ($student) => [
            'school_id' => $school->id, 'student_id' => $student->id, 'grade_id' => $selection['grade_id'],
            'section_id' => $selection['section_id'], 'academic_year' => '2026-2027', 'enrolled_on' => today()->toDateString(),
        ]);
        DB::table('enrollments')->insert($enrollments->all());
        $this->actingAs($this->admin($school))->get($this->card($marks, $selection))->assertUnprocessable()->assertSee('200 students');
        $this->get($this->card($marks, $selection + ['student_id' => $rows[0]['student_id']]))->assertOk();
    }

    private function card(string $marks, array $query): string
    {
        $exam = basename(dirname($marks));
        $school = explode('/', $marks)[3];

        return "/admin/branches/$school/exams/$exam/report-cards?".http_build_query($query);
    }

    private function register(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now(), 'name' => '<b>Demo School</b>', 'branch_code' => 'DEMO']);
        $branch = ['school_id' => $school->id];
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Grade 4']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Math']);
        $other = DB::table('subjects')->insertGetId($branch + ['title' => 'English']);
        $selection = ['grade_id' => $grade, 'section_id' => $section, 'subject_id' => $subject];
        DB::table('grade_section')->insert($branch + ['grade_id' => $grade, 'section_id' => $section]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $other]);
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => 'Academic 2026–27', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $exam = DB::table('exams')->insertGetId($branch + [
            'school_session_id' => $session, 'name' => '<b>Midterm</b>', 'created_by_user_id' => $this->admin($school)->id,
        ]);
        foreach ([$subject => 100, $other => 200] as $id => $maximum) {
            DB::table('exam_subjects')->insert($branch + ['exam_id' => $exam, 'grade_id' => $grade, 'subject_id' => $id, 'max_marks' => $maximum]);
        }
        $rows = [];
        $guardian = DB::table('guardians')->insertGetId($branch + ['guardian_name' => '<b>Guardian</b>']);
        foreach (range(1, 3) as $number) {
            $student = Student::factory()->create($branch + ['admission_number' => (string) $number, 'guardian_id' => $guardian, 'first_name' => '<b>علی</b>', 'last_name' => 'Demo '.$number]);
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
