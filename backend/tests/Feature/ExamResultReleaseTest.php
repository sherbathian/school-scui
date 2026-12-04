<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CalculateExamGrade;
use App\Services\SchoolRoles;
use App\Services\BranchAuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamResultReleaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_checks_completeness_snapshots_results_and_is_idempotent(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $admin = $this->admin($school);
        $this->actingAs($admin);
        $url = substr($marks, 0, -5).'release';
        $query = '?'.http_build_query($selection);
        $this->getJson($url.$query)->assertOk()->assertJsonPath('data.state', 'not_ready')->assertJsonPath('data.missing_entries', 6);
        $this->postJson($url, $selection)->assertConflict()->assertJsonPath('missing_entries', 6);
        $this->complete($marks, $selection, $rows, $other);
        $this->getJson($url.$query)->assertJsonPath('data.state', 'ready')->assertJsonPath('data.can_release', true);
        $this->postJson($url, $selection)->assertCreated()->assertJsonPath('data.version', 1);
        $release = DB::table('exam_result_releases')->first();
        $this->assertSame($admin->id, $release->released_by_user_id);
        $this->assertSame(3, $release->student_count);
        $this->assertSame(2, $release->subject_count);
        $this->assertSame(array_column($rows, 'student_id'), json_decode($release->student_ids, true));
        $this->assertEquals(CalculateExamGrade::legend(), json_decode($release->scale, true));
        $results = $this->getJson(substr($marks, 0, -5).'results'.$query)->assertOk()
            ->assertJsonPath('data.release.version', 1)->assertJsonCount(3, 'data.students')->json('data');
        unset($results['release']);
        $this->assertSame(hash('sha256', json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)), $release->results_hash);
        $this->assertDatabaseHas('branch_audit_entries', ['action' => 'exam_results.released', 'target_id' => (string) $release->id]);
        $this->actingAs($this->admin($school))->postJson($url, $selection)->assertOk()->assertJsonPath('data.version', 1);
        $this->assertDatabaseCount('exam_result_releases', 1);
        $this->assertDatabaseCount('branch_audit_entries', 1);
        $this->getJson($url.$query)->assertJsonPath('data.active_release.version', 1)->assertJsonPath('data.history.0.released_by', $admin->name);
        $card = "/admin/branches/{$school->id}/exams/".basename(dirname($marks)).'/report-cards'.$query;
        $this->get($card)->assertOk()->assertSee('Released on')->assertDontSee('PROVISIONAL, NOT RELEASED');
        $this->assertContains('exam_results.released', BranchAuditLog::ACTIONS);
        $this->assertContains('exam_results.withdrawn', BranchAuditLog::ACTIONS);
        $this->withoutVite()->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]))
            ->get('/admin/audit-log?action=exam_results.released')->assertInertia(fn ($page) => $page
                ->where('actions', BranchAuditLog::ACTIONS)->where('entries.data.0.action', 'exam_results.released'));
    }

    public function test_release_locks_marks_even_after_a_move_and_withdrawal_allows_a_new_version(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $admin = $this->admin($school);
        $this->actingAs($admin);
        $this->complete($marks, $selection, $rows, $other);
        $url = substr($marks, 0, -5).'release';
        $exam = substr($marks, 0, -6);
        $this->postJson($url, $selection)->assertCreated();
        $hash = DB::table('exam_result_releases')->value('results_hash');
        $setup = $this->getJson($exam)->json('data');
        $subjects = collect($setup['subjects'])->map(fn ($subject) => Arr::only($subject, ['grade_id', 'subject_id', 'max_marks']))->all();
        $update = ['name' => 'Renamed exam', 'school_session_id' => $setup['school_session_id'], 'subjects' => $subjects];
        $this->putJson($exam, $update)->assertOk();
        $this->putJson($exam, array_replace($update, ['subjects' => [$subjects[0]]]))->assertConflict();
        $update['subjects'][0]['max_marks'] = 80;
        $this->putJson($exam, $update)->assertConflict();
        $rows[0]['marks'] = '70';
        $rows[2]['marks'] = '80';
        $this->putJson($marks, $selection + ['records' => $rows])->assertConflict();
        $section = DB::table('sections')->insertGetId(['school_id' => $school->id, 'title' => 'Moved']);
        DB::table('grade_section')->insert(['school_id' => $school->id, 'grade_id' => $selection['grade_id'], 'section_id' => $section]);
        $enrollment = DB::table('enrollments')->where('id', $rows[0]['enrollment_id']);
        $enrollment->update(['section_id' => $section]);
        $moved = array_replace($selection, ['section_id' => $section]);
        $card = "/admin/branches/{$school->id}/exams/".basename(dirname($marks)).'/report-cards?';
        $this->get($card.http_build_query($moved + ['student_id' => $rows[0]['student_id']]))->assertOk()
            ->assertSee('PROVISIONAL, NOT RELEASED')->assertDontSee('Released on');
        $this->putJson($marks, $moved + ['records' => [$rows[0]]])->assertConflict();
        $this->postJson($url.'/withdraw', $selection + ['reason' => 'short'])->assertUnprocessable();
        $reason = 'Correct the recorded score.';
        $this->postJson($exam.'/archive')->assertNoContent();
        $this->postJson($url.'/withdraw', $selection + compact('reason'))->assertConflict();
        $this->postJson($exam.'/unarchive')->assertNoContent();
        $this->postJson($url.'/withdraw', $selection + compact('reason'))->assertOk();
        $this->assertDatabaseHas('exam_result_releases', ['version' => 1, 'withdrawn_by_user_id' => $admin->id, 'withdraw_reason' => $reason]);
        $this->assertDatabaseHas('branch_audit_entries', ['action' => 'exam_results.withdrawn']);
        $this->postJson($url.'/withdraw', $selection + compact('reason'))->assertConflict();
        $this->putJson($marks, $moved + ['records' => [$rows[0]]])->assertNoContent();
        $enrollment->update(['section_id' => $selection['section_id']]);
        $this->postJson($url, $selection)->assertCreated()->assertJsonPath('data.version', 2);
        $this->assertNotSame($hash, DB::table('exam_result_releases')->where('version', 2)->value('results_hash'));
    }

    public function test_access_empty_sections_archives_and_grace(): void
    {
        [$school, $marks, $selection, $rows, $other] = $this->register();
        $url = substr($marks, 0, -5).'release';
        $read = $url.'?'.http_build_query($selection);
        $payload = $selection + ['reason' => 'Correct the recorded score.'];
        $this->getJson($read)->assertUnauthorized();
        $this->postJson($url, $payload)->assertUnauthorized();
        $this->postJson($url.'/withdraw', $payload)->assertUnauthorized();
        foreach (['teacher', 'owner', 'group_admin', 'account', 'student'] as $role) {
            $this->actingAs($this->admin($school, $role));
            if (in_array($role, ['teacher', 'account', 'student'], true)) {
                $this->getJson($read)->assertForbidden();
            } else {
                $this->getJson($read)->assertOk()->assertJsonPath('data.can_release', false);
            }
            $this->postJson($url, $payload)->assertForbidden();
            $this->postJson($url.'/withdraw', $payload)->assertForbidden();
        }
        $this->actingAs($this->admin(School::factory()->create()));
        $this->getJson($read)->assertNotFound();
        $this->postJson($url, $payload)->assertNotFound();
        $this->postJson($url.'/withdraw', $payload)->assertNotFound();
        $owner = $this->admin($school, 'owner');
        $this->assign($school, $owner, 'admin');
        $this->actingAs($owner)->getJson($read)->assertJsonPath('data.can_release', true);
        $this->postJson($url, $payload)->assertConflict()->assertJsonPath('missing_entries', 6);
        $this->complete($marks, $selection, $rows, $other);
        $this->postJson($url, $payload)->assertCreated();
        $this->postJson($url.'/withdraw', $payload)->assertOk();
        $this->postJson($url, array_replace($payload, ['section_id' => 9999]))->assertNotFound();
        DB::table('enrollments')->where('school_id', $school->id)->update(['ended_on' => today()->subDay()]);
        $this->postJson($url, $payload)->assertConflict()->assertJsonPath('missing_entries', 0);
        $this->postJson(substr($marks, 0, -5).'archive')->assertNoContent();
        $this->postJson($url, $payload)->assertConflict()->assertJsonPath('message', 'Unarchive the exam before releasing results.');
        $this->postJson(substr($marks, 0, -5).'unarchive')->assertNoContent();
        $module = DB::table('modules')->where('slug', 'exams')->value('id');
        DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => false]);
        $this->getJson($read)->assertForbidden();
        $this->postJson($url, $payload)->assertForbidden();
        $this->postJson($url.'/withdraw', $payload)->assertForbidden();
        DB::table('school_modules')->where('school_id', $school->id)->delete();

        $plan = DB::table('plans')->insertGetId(['slug' => 'release-demo', 'name' => 'Demo']);
        foreach (DB::table('modules')->whereIn('slug', ['exams', 'academics'])->pluck('id') as $entitlement) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $entitlement]);
        }
        DB::table('school_subscriptions')->insert(['school_group_id' => $school->group_id, 'plan_id' => $plan,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->getJson($read)->assertOk();
        $this->postJson($url, $payload)->assertForbidden();
        $this->postJson($url.'/withdraw', $payload)->assertForbidden();
    }

    public function test_release_migration_registers_idempotent_grants_and_reapplies(): void
    {
        [$school] = $this->register();
        $admin = $this->admin($school);
        $migration = require database_path('migrations/2026_12_08_000000_create_exam_result_releases_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            $this->assertFalse(Schema::hasTable('exam_result_releases'));
            $this->assertDatabaseMissing('permissions', ['name' => 'exam_results.release']);
        }
        $migration->up();
        $migration->up();
        $this->assertTrue($admin->fresh()->hasSchoolPermission($school, 'exam_results.release'));
        $this->assertFalse($this->admin($school, 'owner')->hasSchoolPermission($school, 'exam_results.release'));
        $this->assertSame(1, DB::table('permissions')->where('name', 'exam_results.release')->count());
    }

    private function complete(string $marks, array $selection, array $rows, int $other): void
    {
        $rows[2]['marks'] = '80';
        $this->putJson($marks, $selection + ['records' => $rows])->assertNoContent();
        $this->putJson($marks, array_replace($selection, ['subject_id' => $other]) + ['records' => $rows])->assertNoContent();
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
