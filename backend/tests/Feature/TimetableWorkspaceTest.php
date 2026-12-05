<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class TimetableWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_timetable_capability_and_existing_workspace_props_match_branch_roles(): void
    {
        $this->withoutVite();
        $school = $this->school();
        $full = ['academics', 'students', 'inquiries', 'guardians', 'attendance', 'staff', 'fees', 'expenses', 'notices', 'exams', 'timetable'];
        foreach ([
            'admin' => ['manage', $full, 'manage', 'manage'],
            'owner' => ['view', $full, 'view', 'view'],
            'group_admin' => ['view', $full, 'view', 'view'],
            'teacher' => [null, ['attendance', 'notices', 'exams', 'timetable'], 'view', null],
            'account' => [null, ['fees', 'expenses', 'notices'], null, null],
        ] as $role => [$access, $modules, $exams, $assignments]) {
            $this->actingAs($this->member($school, $role))->get($this->url($school))
                ->assertInertia(fn (Assert $page) => $page->component('Admin/BranchWorkspace')
                    ->where('timetableAccess', $access)->where('allowedModules', $modules)
                    ->where('examSetup', $exams)->where('teachingAssignments', $assignments)
                    ->where('operations', true)->where('financePilotGrants', []));
        }

        $this->actingAs($this->member($school, 'student'))->get($this->url($school))->assertForbidden();
        $this->actingAs($this->member($this->school(), 'admin'))->get($this->url($school))->assertNotFound();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]));
        foreach ([$this->url($school), '/admin/operations', '/admin/users'] as $url) {
            $this->get($url)->assertInertia(fn (Assert $page) => $page->where('timetableAccess', null));
        }

        DB::table('school_modules')->insert([
            'school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'timetable')->value('id'),
        ]);
        $this->actingAs($this->member($school, 'admin'))->get($this->url($school))
            ->assertInertia(fn (Assert $page) => $page->where('timetableAccess', null));
    }

    public function test_timetable_is_read_only_in_grace(): void
    {
        $this->withoutVite();
        $school = $this->school();
        $school->forceFill(['verified_at' => now()])->save();
        $plan = DB::table('plans')->insertGetId(['slug' => 'school-grace', 'name' => 'Synthetic']);
        foreach (DB::table('modules')->whereIn('slug', ['academics', 'timetable'])->pluck('id') as $id) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $id]);
        }
        DB::table('school_subscriptions')->insert(['school_group_id' => $school->group_id, 'plan_id' => $plan,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->actingAs($this->member($school, 'admin'))->get($this->url($school))
            ->assertInertia(fn (Assert $page) => $page->where('timetableAccess', 'view'));
    }

    private function school(): School
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => fake()->unique()->slug()]);
        return School::factory()->create(['group_id' => $group, 'status' => 'active', 'institute_type' => 'school']);
    }

    private function member(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        if (in_array($role, ['owner', 'group_admin'], true)) {
            DB::table('school_group_user')->insert([
                'school_group_id' => $school->group_id, 'user_id' => $user->id, 'role' => $role, 'is_active' => true,
            ]);
        } else {
            app(SchoolRoles::class)->ensureDefaults($school);
            $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
            app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);
            $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
        }

        return $user;
    }

    private function url(School $school): string
    {
        return "/admin/branches/{$school->id}/operations?view=timetable";
    }
}
