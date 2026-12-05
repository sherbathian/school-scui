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

class StaffAttendanceWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_MODULES = ['academics', 'students', 'inquiries', 'guardians', 'attendance', 'staff', 'fees', 'expenses', 'notices', 'exams', 'timetable'];

    public function test_existing_workspace_props_match_the_role_snapshots(): void
    {
        $this->withoutVite();
        $school = $this->school();
        foreach ([
            'admin' => self::ADMIN_MODULES,
            'owner' => self::ADMIN_MODULES,
            'teacher' => ['attendance', 'notices', 'exams', 'timetable'],
            'account' => ['fees', 'expenses', 'notices'],
        ] as $role => $modules) {
            $this->actingAs($this->member($school, $role))->get($this->url($school))
                ->assertInertia(fn (Assert $page) => $page->component('Admin/BranchWorkspace')
                    ->where('allowedModules', $modules)
                    ->where('financePilotGrants', [])
                    ->where('academicsEnabled', in_array($role, ['admin', 'owner', 'teacher'], true))
                    ->where('operations', true));
        }
    }

    public function test_staff_attendance_capability_is_scoped_by_role_and_module(): void
    {
        $this->withoutVite();
        $school = $this->school();
        foreach (['admin' => 'manage', 'owner' => 'view', 'group_admin' => 'view', 'teacher' => null, 'account' => null] as $role => $capability) {
            $this->actingAs($this->member($school, $role))->get($this->url($school))
                ->assertInertia(fn (Assert $page) => $page->component('Admin/BranchWorkspace')->where('staffAttendance', $capability));
        }

        $this->actingAs($this->member($school, 'student'))->get($this->url($school))->assertForbidden();
        $this->actingAs($this->member($this->school(), 'admin'))->get($this->url($school))->assertNotFound();
        $this->actingAs(User::factory()->create(['is_super_admin' => true, 'is_active' => true]))
            ->get($this->url($school))->assertInertia(fn (Assert $page) => $page->where('staffAttendance', null));
        $this->get('/admin/operations')->assertInertia(fn (Assert $page) => $page->where('staffAttendance', null));

        DB::table('school_modules')->insert([
            'school_id' => $school->id,
            'module_id' => DB::table('modules')->where('slug', 'attendance')->value('id'),
            'is_enabled' => false,
        ]);
        $this->actingAs($this->member($school, 'admin'))->get($this->url($school))
            ->assertInertia(fn (Assert $page) => $page->where('staffAttendance', null));
    }

    public function test_owner_can_read_the_api_but_cannot_save(): void
    {
        $school = $this->school();
        $url = "/api/schools/{$school->id}/staff-attendance";
        $date = today()->toDateString();
        $this->actingAs($this->member($school, 'owner'))->getJson($url.'?attendance_date='.$date)->assertOk();
        $this->putJson($url, ['attendance_date' => $date, 'records' => []])->assertForbidden();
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
        return "/admin/branches/{$school->id}/operations";
    }
}
