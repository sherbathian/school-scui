<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExamSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_replace_subjects_archive_restore_and_delete(): void
    {
        $school = School::factory()->create();
        $payload = $this->setupData($school);
        $url = $this->url($school);
        $this->actingAs($this->actor($school, 'admin'));
        $id = $this->postJson($url, $payload)->assertCreated()->json('data.id');
        $this->postJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('name');
        $otherSession = $this->setupData($school, 'Next')['school_session_id'];
        $this->postJson($url, array_replace($payload, ['school_session_id' => $otherSession]))->assertCreated();
        $exam = "$url/$id";
        $original = $payload['subjects'];
        $payload['subjects'][0]['max_marks'] = 200;
        $this->putJson($exam, $payload)->assertOk()->assertJsonPath('data.subjects.0.max_marks', 200);
        $this->assertDatabaseMissing('exam_subjects', ['exam_id' => $id, 'max_marks' => $original[0]['max_marks']]);
        $this->assertDatabaseHas('exam_subjects', ['exam_id' => $id, 'max_marks' => 200]);
        $this->postJson("$exam/archive")->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$url?include_archived=1")->assertOk()->assertJsonCount(2, 'data');
        $this->postJson("$exam/unarchive")->assertNoContent();
        DB::enableQueryLog();
        $this->getJson($exam)->assertOk()->assertJsonPath('data.archived_at', null);
        $this->getJson($url)->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $this->assertFalse(collect($queries)->contains(fn ($entry) => preg_match('/^\s*(insert|update|delete|replace)\b/i', $entry['query']) === 1));
        $this->deleteJson($exam)->assertNoContent();
        $this->assertDatabaseMissing('exam_subjects', ['exam_id' => $id]);
        $this->getJson($exam)->assertNotFound();
    }

    public function test_invalid_setup_is_rejected_without_replacing_existing_subjects(): void
    {
        $school = School::factory()->create();
        $payload = $this->setupData($school);
        $foreign = $this->setupData(School::factory()->create());
        $this->actingAs($this->actor($school, 'admin'));
        $url = $this->url($school);
        $id = $this->postJson($url, $payload)->assertCreated()->json('data.id');
        $subject = $payload['subjects'][0];
        $unlinked = DB::table('subjects')->insertGetId(['school_id' => $school->id, 'title' => 'Unlinked']);
        $cases = [
            ['starts_on' => '2026-12-12', 'ends_on' => '2026-12-11'],
            ['starts_on' => 'bad-date'],
            ['school_session_id' => $foreign['school_session_id']],
            ['subjects' => [$subject, $subject]],
            ['subjects' => [array_replace($subject, ['subject_id' => $unlinked])]],
        ];
        foreach (['grade_id', 'subject_id'] as $key) {
            $cases[] = ['subjects' => [array_replace($subject, [$key => $foreign['subjects'][0][$key]])]];
        }
        foreach ([0, 1001, 1.5] as $marks) {
            $cases[] = ['subjects' => [array_replace($subject, ['max_marks' => $marks])]];
        }
        foreach ($cases as $changes) {
            $this->putJson("$url/$id", array_replace($payload, $changes))->assertUnprocessable();
        }
        $this->assertDatabaseCount('exam_subjects', 1);
        $this->assertDatabaseHas('exam_subjects', $subject + ['exam_id' => $id]);
    }

    public function test_every_endpoint_enforces_scope_roles_module_and_grace(): void
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => 'demo']);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $url = $this->url($school);
        $payload = $this->setupData($school);
        foreach ([['GET', $url], ['GET', "$url/1"], ['POST', $url], ['PUT', "$url/1"],
            ['POST', "$url/1/archive"], ['POST', "$url/1/unarchive"], ['DELETE', "$url/1"]] as [$method, $path]) {
            $this->json($method, $path)->assertUnauthorized();
        }
        $this->withoutVite();
        $this->actingAs($this->actor($school, 'admin'));
        $id = $this->postJson($url, $payload)->assertCreated()->json('data.id');
        $reads = [['GET', $url], ['GET', "$url/$id"]];
        $writes = [['POST', $url], ['PUT', "$url/$id"], ['POST', "$url/$id/archive"],
            ['POST', "$url/$id/unarchive"], ['DELETE', "$url/$id"]];
        foreach (['teacher', 'owner', 'group_admin', 'account', 'student', 'group_accountant', 'group_viewer'] as $role) {
            $user = $this->actor($school, $role);
            $canView = in_array($role, ['teacher', 'owner', 'group_admin'], true);
            $this->assertSame($canView, $user->hasSchoolPermission($school, 'exams.view'));
            $this->assertFalse($user->hasSchoolPermission($school, 'exams.manage'));
            $this->assertSame($canView, in_array('exams', $user->schoolhouseOperationModules($school), true));
            $this->actingAs($user);
            $workspace = $this->get("/admin/branches/{$school->id}/operations");
            if ($workspace->status() === 403) {
                $this->assertContains($role, ['student', 'group_viewer']);
            } else {
                $workspace->assertOk()->assertInertia(fn (Assert $page) => $page
                    ->where('allowedModules', fn ($modules) => in_array('exams', collect($modules)->all(), true) === $canView));
            }
            foreach ($reads as [$method, $path]) {
                $this->json($method, $path)->assertStatus($canView ? 200 : 403);
            }
            foreach ($writes as [$method, $path]) {
                $this->json($method, $path)->assertForbidden();
            }
            if ($role === 'owner') {
                $expected = DB::table('permissions')->where('guard_name', 'web')->where('name', 'not like', 'platform.%')
                    ->whereNotIn('name', ['users.view', 'users.create', 'users.update', 'users.delete', 'staff_attendance.manage', 'exams.manage', 'exam_marks.manage', 'exam_results.release', 'teaching.manage', 'timetable.manage', 'certificates.manage'])
                    ->pluck('name')->sort()->values()->all();
                $this->assertSame($expected, collect($user->permissionsForSchool($school))->sort()->values()->all());
                $this->assign($user, $school, 'admin');
                $this->putJson("$url/$id", $payload)->assertOk();
            }
        }
        $foreign = $this->actor(School::factory()->create(), 'admin');
        $this->actingAs($foreign);
        foreach ([...$reads, ...$writes] as [$method, $path]) {
            $this->json($method, $path)->assertNotFound();
        }
        $module = DB::table('modules')->where('slug', 'exams')->value('id');
        DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => false]);
        $this->actingAs($this->actor($school, 'admin'));
        foreach ([...$reads, ...$writes] as [$method, $path]) {
            $this->json($method, $path)->assertForbidden();
        }
        DB::table('school_modules')->where('school_id', $school->id)->delete();
        $plan = DB::table('plans')->insertGetId(['slug' => 'demo', 'name' => 'Demo']);
        foreach (DB::table('modules')->whereIn('slug', ['exams', 'academics'])->pluck('id') as $entitlement) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $entitlement]);
        }
        DB::table('school_subscriptions')->insert([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(),
        ]);
        $this->getJson("$url/$id")->assertOk();
        $this->postJson("$url/$id/archive")->assertForbidden()
            ->assertJsonPath('message', 'This module is read-only during the subscription grace period.');
    }

    public function test_migration_registers_tier_entitlements_idempotently_and_is_reversible(): void
    {
        $tier = DB::table('plans')->insertGetId(['slug' => 'starter', 'name' => 'Starter']);
        $other = DB::table('plans')->insertGetId(['slug' => 'demo', 'name' => 'Demo']);
        $migration = require database_path('migrations/2026_12_06_000000_create_exam_setup_tables_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            $this->assertFalse(Schema::hasTable('exams'));
            $this->assertFalse(Schema::hasTable('exam_subjects'));
            $this->assertDatabaseMissing('permissions', ['name' => 'exams.view']);
            $migration->up();
        }
        $migration->up();
        $migration->up();
        $module = DB::table('modules')->where('slug', 'exams')->value('id');
        $this->assertSame([$tier], DB::table('plan_modules')->where('module_id', $module)->pluck('plan_id')->all());
        $this->assertDatabaseMissing('plan_modules', ['plan_id' => $other, 'module_id' => $module]);
    }

    private function setupData(School $school, string $label = 'Demo'): array
    {
        $branch = ['school_id' => $school->id];
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => $label, 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $grade = DB::table('grades')->insertGetId($branch + ['title' => $label]);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => $label]);
        $link = ['grade_id' => $grade, 'subject_id' => $subject];
        DB::table('grade_subject')->insert($branch + $link);

        return ['name' => 'Mid-Term', 'school_session_id' => $session, 'subjects' => [$link + ['max_marks' => 100]]];
    }

    private function actor(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        if ($role === 'owner' || str_starts_with($role, 'group_')) {
            DB::table('school_group_user')->insert([
                'school_group_id' => $school->group_id, 'user_id' => $user->id, 'role' => $role, 'is_active' => true,
            ]);
        } else {
            $this->assign($user, $school, $role);
        }

        return $user;
    }

    private function assign(User $user, School $school, string $role): void
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
    }

    private function url(School $school): string
    {
        return "/api/schools/{$school->id}/exams";
    }
}
