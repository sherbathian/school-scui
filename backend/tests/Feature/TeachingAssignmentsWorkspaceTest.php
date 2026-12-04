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

class TeachingAssignmentsWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_assignments_workspace_matches_api_access(): void
    {
        $this->withoutVite();
        $school = $this->school();

        foreach (['admin' => 'manage', 'owner' => 'view', 'group_admin' => 'view', 'teacher' => null, 'account' => null] as $role => $access) {
            $this->actingAs($this->member($school, $role))->get($this->url($school))
                ->assertInertia(fn (Assert $page) => $page->component('Admin/BranchWorkspace')->where('teachingAssignments', $access));
        }

        $this->actingAs($this->member($this->school(), 'admin'))->get($this->url($school))->assertNotFound();

        DB::table('school_modules')->insert([
            'school_id' => $school->id,
            'module_id' => DB::table('modules')->where('slug', 'academics')->value('id'),
            'is_enabled' => false,
        ]);
        $this->actingAs($this->member($school, 'admin'))->get($this->url($school))
            ->assertInertia(fn (Assert $page) => $page->where('teachingAssignments', null));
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
        return "/admin/branches/{$school->id}/operations?view=teacher-assignments";
    }
}
