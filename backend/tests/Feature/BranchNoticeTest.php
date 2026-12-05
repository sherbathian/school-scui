<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_notices_and_staff_see_only_current_publications(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2)->setTime(12, 0));
        $school = School::factory()->create();
        $admin = $this->member($school, 'admin');
        $teacher = $this->member($school, 'teacher');
        $account = $this->member($school, 'account');
        $student = $this->member($school, 'student');
        $otherAdmin = $this->member(School::factory()->create(), 'admin');
        $url = "/api/schools/{$school->id}/notices";
        $body = "<script>alert(1)</script>\nSecond line";
        $data = ['title' => 'School update', 'body' => $body, 'expires_at' => '2026-12-02'];

        $this->actingAs($admin)->postJson($url, $data + ['school_id' => $school->id + 1])
            ->assertUnprocessable();
        $id = $this->postJson($url, $data)->assertCreated()->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.created_by', $admin->id)->json('data.id');
        $this->assertDatabaseHas('branch_notices', ['id' => $id, 'school_id' => $school->id, 'body' => $body]);
        foreach ([$teacher, $account] as $viewer) {
            $this->actingAs($viewer)->getJson($url)->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('can_manage', false);
            $this->postJson($url, $data)->assertForbidden();
            $this->patchJson("$url/$id", ['status' => 'published'])->assertForbidden();
        }

        $this->actingAs($student)->getJson($url)->assertForbidden();
        $inactive = $this->member($school, 'teacher');
        $inactive->forceFill(['is_active' => false])->save();
        $this->actingAs($inactive)->getJson($url)->assertForbidden();
        $this->actingAs($otherAdmin)->getJson($url)->assertNotFound();
        $this->patchJson("$url/$id", ['status' => 'published'])->assertNotFound();
        $this->actingAs($admin)->patchJson("$url/$id", ['status' => 'published'])->assertOk()
            ->assertJsonPath('data.published_by', $admin->id);
        foreach ([$teacher, $account] as $viewer) {
            $this->actingAs($viewer)->getJson($url)->assertOk()->assertJsonPath('data.0.body', $body)
                ->assertDontSee('<script>', false);
        }
        $this->travel(1)->day();
        foreach ([$teacher, $account] as $viewer) {
            $this->actingAs($viewer)->getJson($url)->assertOk()->assertJsonCount(0, 'data');
        }
        $this->actingAs($admin)->getJson($url)->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson("$url/$id", ['status' => 'draft'])->assertOk()->assertJsonPath('data.status', 'draft');
        $this->patchJson("$url/$id", ['status' => 'archived'])->assertOk()->assertJsonPath('data.status', 'archived');
        $this->assertDatabaseHas('branch_notices', ['id' => $id, 'status' => 'archived']);

        DB::table('school_modules')->insert(['school_id' => $school->id,
            'module_id' => DB::table('modules')->where('slug', 'notices')->value('id'), 'is_enabled' => false]);
        $this->getJson($url)->assertForbidden();
        $this->postJson($url, $data)->assertForbidden();
    }

    public function test_new_provisioning_and_workspace_keep_other_role_modules_unchanged(): void
    {
        $school = School::factory()->create();
        $expected = [
            'admin' => ['academics', 'students', 'attendance', 'guardians', 'inquiries', 'staff', 'fees', 'expenses', 'notices', 'exams', 'timetable'],
            'teacher' => ['attendance', 'notices', 'exams', 'timetable'],
            'account' => ['fees', 'expenses', 'notices'],
            'student' => [],
        ];
        foreach ($expected as $role => $modules) {
            $user = $this->member($school, $role);
            $this->assertSame($modules, $user->schoolhouseOperationModules($school));
            $this->assertSame($role !== 'student', $user->hasSchoolPermission($school, 'notices.view'));
            $this->assertSame($role === 'admin', $user->hasSchoolPermission($school, 'notices.manage'));
            $response = $this->withoutVite()->actingAs($user)->get("/admin/branches/{$school->id}/operations");
            if ($role === 'student') {
                $response->assertForbidden();
            } else {
                $response->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Admin/BranchWorkspace')
                    ->where('allowedModules', fn ($actual): bool => collect($actual)->sort()->values()->all()
                        === collect($modules)->sort()->values()->all()));
            }
        }
    }

    public function test_migration_registers_existing_role_grants_without_duplicates(): void
    {
        $file = database_path('migrations/2026_12_03_000000_create_branch_notices_and_register_access.php');
        $this->assertFileExists($file);
        $migration = require $file;
        $school = School::factory()->create();
        $roles = collect(['admin', 'school_admin', 'owner', 'group_admin', 'teacher', 'account', 'accountant', 'group_accountant', 'student'])
            ->mapWithKeys(fn (string $role) => [$role => Role::create(['name' => $role, 'team_id' => $school->id, 'guard_name' => 'web'])->id]);
        $migration->up();
        $migration->up();
        $this->assertSame(1, DB::table('modules')->where('slug', 'notices')->count());
        foreach (['notices.manage' => 4, 'notices.view' => 8] as $permission => $count) {
            $registered = DB::table('permissions')->where('name', $permission)->where('guard_name', 'web');
            $this->assertSame(1, $registered->count());
            $this->assertSame($count, DB::table('role_has_permissions')->where('permission_id', $registered->value('id'))
                ->whereIn('role_id', $roles)->count());
        }
    }

    private function member(School $school, string $role): User
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
        setPermissionsTeamId(0);

        return $user;
    }
}
