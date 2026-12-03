<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamMarksTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_saves_three_states_and_only_updates_changed_records(): void
    {
        [$school, $url, $selection, $rows] = $this->register();
        $first = $this->admin($school);
        $this->actingAs($first)->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $this->getJson($url.'?'.http_build_query($selection))->assertOk()
            ->assertJsonPath('data.students.0.marks', '0.00')
            ->assertJsonPath('data.students.1.is_absent', true)
            ->assertJsonPath('data.students.2.updated_at', null);
        $markQuery = DB::table('exam_marks')->where('student_id', $rows[0]['student_id']);
        $originalTimestamp = $markQuery->value('updated_at');
        $second = $this->admin($school);
        $this->travel(1)->minutes();
        $this->actingAs($second)->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $initial = $markQuery->first();
        $this->assertSame($originalTimestamp, $initial->updated_at);
        $this->assertSame($first->id, $initial->marked_by_user_id);
        $rows[0]['marks'] = '100.00';
        $rows[1]['is_absent'] = false;
        $this->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $this->assertDatabaseCount('exam_marks', 1);
        $corrected = DB::table('exam_marks')->where('id', $initial->id)->first();
        $this->assertSame($second->id, $corrected->marked_by_user_id);
        $this->assertNotSame($initial->updated_at, $corrected->updated_at);
    }

    public function test_invalid_marks_and_stale_or_foreign_rows_are_rejected(): void
    {
        [$school, $url, $selection, $rows] = $this->register();
        $this->actingAs($this->admin($school));
        [, $foreignUrl, , $foreignRows] = $this->register();
        $foreignExam = basename(dirname($foreignUrl));
        $this->getJson("/api/schools/{$school->id}/exams/$foreignExam/marks?".http_build_query($selection))->assertNotFound();
        $cases = [array_slice($rows, 1), [...$rows, $rows[0]], [...$rows, $foreignRows[0]]];
        foreach (['100.01', '-1', '1.001', 'bad'] as $marks) {
            $cases[] = [array_replace($rows[0], ['marks' => $marks]), $rows[1], $rows[2]];
        }
        foreach (['is_absent' => true, 'student_id' => $foreignRows[0]['student_id'], 'enrollment_id' => $foreignRows[0]['enrollment_id']] as $key => $value) {
            $cases[] = [array_replace($rows[0], [$key => $value]), $rows[1], $rows[2]];
        }
        foreach ($cases as $records) {
            $this->putJson($url, $selection + compact('records'))->assertUnprocessable();
        }
        $this->assertDatabaseCount('exam_marks', 0);
    }

    public function test_exam_setup_preserves_marked_subjects_and_rejects_destructive_changes(): void
    {
        [$school, $url, $selection, $rows] = $this->register();
        $this->actingAs($this->admin($school))->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $examUrl = substr($url, 0, -6);
        $exam = $this->getJson($examUrl)->assertOk()->json('data');
        $branch = ['school_id' => $school->id];
        $otherSubject = DB::table('subjects')->insertGetId($branch + ['title' => 'Science']);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $selection['grade_id'], 'subject_id' => $otherSubject]);
        $subject = ['grade_id' => $selection['grade_id'], 'subject_id' => $selection['subject_id'], 'max_marks' => 100];
        $other = array_replace($subject, ['subject_id' => $otherSubject]);
        $setup = ['name' => $exam['name'], 'school_session_id' => $exam['school_session_id']];
        $rows[0]['marks'] = '75.50';
        $this->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $mark = DB::table('exam_marks')->whereNotNull('marks')->first();
        $this->putJson($examUrl, $setup + ['subjects' => [$subject, $other]])->assertOk();
        $this->assertDatabaseHas('exam_marks', ['id' => $mark->id, 'exam_subject_id' => $mark->exam_subject_id]);
        $this->putJson($examUrl, $setup + ['subjects' => [array_replace($subject, ['max_marks' => 75])]])->assertUnprocessable()
            ->assertJsonValidationErrors('subjects.0.max_marks');
        $this->putJson($examUrl, $setup + ['subjects' => [$other]])->assertConflict();
        $this->deleteJson($examUrl)->assertConflict();
        $this->postJson($examUrl.'/archive')->assertNoContent();
        $this->getJson($url.'?'.http_build_query($selection))->assertConflict();
        $this->putJson($url, $selection + ['records' => $rows])->assertConflict();
    }

    public function test_marks_access_checks_roles_branch_module_and_grace(): void
    {
        [$school, $url, $selection, $rows] = $this->register();
        $read = $url.'?'.http_build_query($selection);
        $payload = $selection + ['records' => $rows];
        $this->getJson($read)->assertUnauthorized();
        $this->putJson($url, $payload)->assertUnauthorized();
        foreach (['teacher', 'owner', 'group_admin', 'account', 'student', 'group_accountant', 'group_viewer'] as $role) {
            $canView = in_array($role, ['teacher', 'owner', 'group_admin'], true);
            $this->actingAs($this->admin($school, $role))->getJson($read)->assertStatus($canView ? 200 : 403);
            $this->putJson($url, $payload)->assertForbidden();
        }
        $owner = $this->admin($school, 'owner');
        $this->assign($school, $owner, 'admin');
        $this->actingAs($owner)->putJson($url, $payload)->assertNoContent();
        $this->actingAs($this->admin(School::factory()->create()))->getJson($read)->assertNotFound();
        $this->putJson($url, $payload)->assertNotFound();

        $module = DB::table('modules')->where('slug', 'exams')->value('id');
        $branchModule = ['school_id' => $school->id, 'module_id' => $module];
        DB::table('school_modules')->insert($branchModule + ['is_enabled' => false]);
        $this->actingAs($this->admin($school))->getJson($read)->assertForbidden();
        $this->putJson($url, $payload)->assertForbidden();
        DB::table('school_modules')->where($branchModule)->delete();

        $plan = DB::table('plans')->insertGetId(['slug' => 'marks-demo', 'name' => 'Demo']);
        foreach (DB::table('modules')->whereIn('slug', ['exams', 'academics'])->pluck('id') as $entitlement) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $entitlement]);
        }
        DB::table('school_subscriptions')->insert([
            'school_group_id' => $school->group_id, 'plan_id' => $plan,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(),
        ]);
        $this->getJson($read)->assertOk();
        $this->putJson($url, $payload)->assertForbidden();
    }

    public function test_register_excludes_ineligible_enrollments_and_retains_departed_marks(): void
    {
        [$school, $url, $selection, $rows] = $this->register();
        $this->actingAs($this->admin($school))->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $read = fn (array $filters) => $url.'?'.http_build_query($filters + $selection);
        foreach (['grade_id', 'section_id', 'subject_id'] as $key) {
            $this->getJson($read([$key => 9999]))->assertNotFound();
        }
        foreach (['academic_year' => '2025-2026', 'enrolled_on' => today()->addDay()->toDateString(), 'ended_on' => today()->subDay()->toDateString()] as $key => $value) {
            $enrollment = DB::table('enrollments')->where('id', $rows[0]['enrollment_id']);
            $previous = $enrollment->value($key);
            $enrollment->update([$key => $value]);
            $this->getJson($read([]))->assertOk()->assertJsonCount(2, 'data.students');
            $this->putJson($url, $selection + ['records' => $rows])->assertUnprocessable();
            $enrollment->update([$key => $previous]);
        }
        DB::table('enrollments')->where('id', $rows[0]['enrollment_id'])->update(['ended_on' => today()->toDateString()]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson($read([]))->assertOk()->assertJsonCount(3, 'data.students');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn ($query) => preg_match('/^\s*(insert|update|delete|replace)\b/i', $query['query']) === 1));
        $this->assertDatabaseHas('exam_marks', ['student_id' => $rows[0]['student_id'], 'marks' => 0]);
    }

    public function test_marks_migration_can_reapply_and_grants_are_idempotent(): void
    {
        [$school] = $this->register();
        $teacher = $this->admin($school, 'teacher');
        $migration = require database_path('migrations/2026_12_07_000000_create_exam_marks_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            $this->assertFalse(Schema::hasTable('exam_marks'));
            $this->assertDatabaseMissing('permissions', ['name' => 'exam_marks.view']);
        }
        $migration->up();
        $migration->up();
        $this->assertTrue(Schema::hasTable('exam_marks'));
        $this->assertSame(2, DB::table('permissions')->whereIn('name', ['exam_marks.view', 'exam_marks.manage'])->count());
        $this->assertTrue($teacher->fresh()->hasSchoolPermission($school, 'exam_marks.view'));
        $this->assertFalse($teacher->fresh()->hasSchoolPermission($school, 'exam_marks.manage'));
    }

    private function register(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $branch = ['school_id' => $school->id];
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Demo']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Math']);
        $selection = ['grade_id' => $grade, 'section_id' => $section, 'subject_id' => $subject];
        DB::table('grade_section')->insert($branch + ['grade_id' => $grade, 'section_id' => $section]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => 'Demo', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $exam = DB::table('exams')->insertGetId($branch + [
            'school_session_id' => $session, 'name' => 'Demo', 'created_by_user_id' => $this->admin($school)->id,
        ]);
        DB::table('exam_subjects')->insert($branch + ['exam_id' => $exam, 'grade_id' => $grade, 'subject_id' => $subject, 'max_marks' => 100]);
        $rows = [];
        foreach (range(1, 3) as $number) {
            $student = Student::factory()->create($branch + ['admission_number' => (string) $number]);
            $enrollment = DB::table('enrollments')->insertGetId($branch + [
                'student_id' => $student->id, 'grade_id' => $grade, 'section_id' => $section,
                'academic_year' => '2026-2027', 'enrolled_on' => today()->toDateString(),
            ]);
            $rows[] = ['student_id' => $student->id, 'enrollment_id' => $enrollment, 'marks' => $number === 1 ? '0' : null, 'is_absent' => $number === 2];
        }

        return [$school, "/api/schools/{$school->id}/exams/$exam/marks", $selection, $rows];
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
