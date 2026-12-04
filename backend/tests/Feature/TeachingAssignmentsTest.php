<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeachingAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_register_updates_only_submitted_changes_and_keeps_inactive_assignments(): void
    {
        [$school, $class, $subjects, $staff] = $this->fixtures();
        $admin = $this->member($school, 'admin');
        $url = "/api/schools/{$school->id}/teaching-assignments";
        $rows = array_map(fn ($id) => ['subject_id' => $id, 'staff_id' => $staff], $subjects);
        $payload = $class + ['assignments' => $rows, 'class_teacher_staff_id' => $staff];
        $this->actingAs($admin)->putJson($url, $payload)->assertOk()
            ->assertJsonPath('subjects.0.staff.id', $staff)->assertJsonPath('class_teacher.id', $staff);
        $before = DB::table('teaching_assignments')->orderBy('id')->get()->toArray();
        $this->travel(1)->minutes();
        $this->putJson($url, $payload)->assertOk();
        $this->assertEquals($before, DB::table('teaching_assignments')->orderBy('id')->get()->toArray());
        DB::table('staff')->where('id', $staff)->update(['status' => 'inactive']);
        $this->putJson($url, $payload)->assertOk()->assertJsonPath('subjects.0.staff.staff_status', 'inactive')
            ->assertJsonCount(0, 'teachers');
        $this->putJson($url, $class + ['assignments' => [['subject_id' => $subjects[0], 'staff_id' => null]]])
            ->assertOk()->assertJsonPath('subjects.0.staff', null)->assertJsonPath('subjects.1.staff.id', $staff)
            ->assertJsonPath('class_teacher.id', $staff);
        $this->putJson($url, $class + ['assignments' => [$rows[0]]])->assertUnprocessable()->assertJsonValidationErrors('assignments.0.staff_id');
        $this->getJson($url.'?'.http_build_query(['session_id' => $class['session_id'], 'staff_id' => $staff]))
            ->assertOk()->assertJsonCount(1, 'assignments')->assertJsonCount(1, 'classes');
        $this->putJson($url, $class + ['class_teacher_staff_id' => null])->assertOk()->assertJsonPath('class_teacher', null);
        $this->assertDatabaseCount('teaching_assignments', 1);
    }

    public function test_validation_and_branch_authorization_apply_to_direct_requests(): void
    {
        [$school, $class, $subjects, $staff] = $this->fixtures();
        [$other, $foreign, $foreignSubjects, $foreignStaff] = $this->fixtures();
        $url = "/api/schools/{$school->id}/teaching-assignments";
        $row = ['subject_id' => $subjects[0], 'staff_id' => $staff];
        $payload = $class + ['assignments' => [$row]];
        $query = $url.'?'.http_build_query($class);
        $this->getJson($query)->assertUnauthorized();
        $this->putJson($url, $payload)->assertUnauthorized();
        $this->actingAs($this->member($other, 'admin'))->getJson($query)->assertNotFound();
        $this->putJson($url, $payload)->assertNotFound();
        foreach (['teacher', 'account', 'student'] as $role) {
            $this->actingAs($this->member($school, $role))->getJson($query)->assertForbidden();
            $this->putJson($url, $payload)->assertForbidden();
        }
        foreach (['owner', 'group_admin'] as $role) {
            $owner = User::factory()->create(['is_active' => true]);
            DB::table('school_group_user')->insert(['school_group_id' => $school->group_id, 'user_id' => $owner->id, 'role' => $role, 'is_active' => true]);
            $this->actingAs($owner)->getJson($query)->assertOk();
            $this->putJson($url, $payload)->assertForbidden();
        }
        $this->actingAs($this->member($school, 'admin'));
        foreach ([$class, $class + ['assignments' => []], $class + ['assignments' => [$row, $row]],
            $class + ['assignments' => [['subject_id' => $foreignSubjects[0], 'staff_id' => $staff]]],
            $class + ['assignments' => [['subject_id' => $subjects[0], 'staff_id' => $foreignStaff]]]] as $bad) {
            $this->putJson($url, $bad)->assertUnprocessable();
        }
        foreach ($foreign as $field => $value) {
            $this->putJson($url, [$field => $value] + $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->getJson($url.'?'.http_build_query(['session_id' => $class['session_id'], 'staff_id' => $foreignStaff]))
            ->assertUnprocessable()->assertJsonValidationErrors('staff_id');
        foreach (['session_id' => 'school_sessions', 'grade_id' => 'grades', 'section_id' => 'sections'] as $field => $table) {
            DB::table($table)->where('id', $class[$field])->update(['status' => 'inactive']);
            $this->putJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors($field);
            DB::table($table)->where('id', $class[$field])->update(['status' => 'active']);
        }
        DB::table('staff')->where('id', $staff)->update(['deleted_at' => now()]);
        $this->putJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('assignments.0.staff_id');
        $this->assertDatabaseCount('teaching_assignments', 0);
        $this->assertDatabaseCount('class_teacher_assignments', 0);
    }

    public function test_class_units_are_unique_and_the_same_teacher_can_be_assigned_to_multiple_sections(): void
    {
        [$school, $class, $subjects, $staff] = $this->fixtures();
        $url = "/api/schools/{$school->id}/teaching-assignments";
        $branch = ['school_id' => $school->id];
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'B']);
        $unlinked = DB::table('subjects')->insertGetId($branch + ['title' => 'Unlinked']);
        $payload = ['assignments' => [['subject_id' => $subjects[0], 'staff_id' => $staff]], 'class_teacher_staff_id' => $staff];
        $this->actingAs($this->member($school, 'admin'));
        $this->putJson($url, ['section_id' => $section] + $class + $payload)->assertUnprocessable()->assertJsonValidationErrors('section_id');
        $this->putJson($url, $class + ['assignments' => [['subject_id' => $unlinked, 'staff_id' => $staff]]])
            ->assertUnprocessable()->assertJsonValidationErrors('assignments.0.subject_id');
        DB::table('grade_section')->insert($branch + ['grade_id' => $class['grade_id'], 'section_id' => $section]);
        foreach ([$class['section_id'], $section] as $sectionId) {
            $this->putJson($url, ['section_id' => $sectionId] + $class + $payload)->assertOk();
        }
        foreach (['teaching_assignments', 'class_teacher_assignments'] as $table) {
            $record = (array) DB::table($table)->orderBy('id')->first();
            unset($record['id']);
            try {
                DB::table($table)->insert($record);
                $this->fail("Duplicate accepted in {$table}.");
            } catch (UniqueConstraintViolationException) {
                $this->assertDatabaseCount($table, 2);
            }
        }

        DB::enableQueryLog();
        try {
            $this->getJson($url.'?'.http_build_query($class))->assertOk()->assertJsonCount(1, 'teachers');
            $this->getJson($url.'?'.http_build_query(['staff_id' => $staff, 'session_id' => $class['session_id']]))
                ->assertOk()->assertJsonCount(2, 'classes')->assertJsonCount(2, 'assignments');
            foreach (DB::getQueryLog() as $query) {
                $this->assertStringStartsWith('select ', strtolower($query['query']));
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_academics_switch_and_grace_gate_access_and_branch_admin_grant_allows_an_owner_to_write(): void
    {
        [$school, $class, $subjects, $staff] = $this->fixtures();
        $owner = $this->member($school, 'admin');
        DB::table('school_group_user')->insert(['school_group_id' => $school->group_id, 'user_id' => $owner->id, 'role' => 'owner', 'is_active' => true]);
        $url = "/api/schools/{$school->id}/teaching-assignments";
        $query = $url.'?'.http_build_query($class);
        $data = $class + ['assignments' => [['subject_id' => $subjects[0], 'staff_id' => $staff]]];
        $this->actingAs($owner)->putJson($url, $data)->assertOk();
        $module = DB::table('modules')->where('slug', 'academics')->value('id');
        DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => false]);
        $this->getJson($query)->assertForbidden();
        $this->putJson($url, $data)->assertForbidden();
        DB::table('school_modules')->where('school_id', $school->id)->delete();
        $plan = DB::table('plans')->insertGetId(['slug' => 'synthetic', 'name' => 'Synthetic']);
        DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $module]);
        DB::table('school_subscriptions')->insert([
            'school_group_id' => $school->group_id, 'plan_id' => $plan, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay(),
        ]);
        $this->getJson($query)->assertOk();
        $this->putJson($url, $data)->assertForbidden()
            ->assertJsonPath('message', 'This module is read-only during the subscription grace period.');
    }

    public function test_registration_is_idempotent_and_new_branches_inherit_the_admin_permissions(): void
    {
        $school = School::factory()->create();
        app(SchoolRoles::class)->ensureDefaults($school);
        $migration = require database_path('migrations/2026_12_11_000000_create_teaching_assignments_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            $this->assertFalse(Schema::hasTable('teaching_assignments'));
            $this->assertFalse(Schema::hasTable('class_teacher_assignments'));
            $this->assertDatabaseMissing('permissions', ['name' => 'teaching.view']);
        }
        $migration->up();
        $migration->up();
        foreach ([$school, School::factory()->create()] as $branch) {
            app(SchoolRoles::class)->ensureDefaults($branch);
            foreach (['admin' => ['teaching.manage', 'teaching.view'], 'teacher' => []] as $role => $expected) {
                $actual = Role::query()->where('team_id', $branch->id)->where('name', $role)->firstOrFail()
                    ->permissions()->where('permissions.name', 'like', 'teaching.%')->orderBy('permissions.name')->pluck('permissions.name')->all();
                $this->assertSame($expected, $actual);
            }
        }
    }

    private function fixtures(): array
    {
        $group = DB::table('school_groups')->insertGetId(['slug' => fake()->uuid(), 'name' => 'Synthetic']);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $branch = ['school_id' => $school->id];
        $session = DB::table('school_sessions')->insertGetId($branch + ['title' => '2026–2027', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Grade 1']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        DB::table('grade_section')->insert($branch + ['grade_id' => $grade, 'section_id' => $section]);
        $subjects = [];
        foreach (['English', 'Math'] as $title) {
            $subjects[] = $subject = DB::table('subjects')->insertGetId($branch + ['title' => $title]);
            DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        }
        $staff = DB::table('staff')->insertGetId($branch + [
            'designation_id' => DB::table('designations')->insertGetId($branch + ['title' => 'Instructor']),
            'department_id' => DB::table('departments')->insertGetId($branch + ['title' => 'Academic']),
            'staff_no' => 'S-01', 'first_name' => 'Synthetic', 'last_name' => 'Teacher',
            'gender' => 'female', 'birth_date' => '1990-01-01', 'joining_date' => '2026-01-01',
        ]);

        return [$school, ['session_id' => $session, 'grade_id' => $grade, 'section_id' => $section], $subjects, $staff];
    }

    private function member(School $school, string $role): User
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());

        return $user;
    }
}
