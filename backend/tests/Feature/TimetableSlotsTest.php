<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TimetableSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_writes_and_derived_teacher_conflicts(): void
    {
        [$school, $url, $scope, $cell, $other, $staff, $period] = $this->fixture();
        $otherScope = ['section_id' => $other] + $scope;
        $second = ['day' => 2] + $cell;
        $this->putJson($url, $scope + ['cells' => [$cell, $second]])->assertOk()
            ->assertJsonCount(2, 'data.slots')->assertJsonPath('data.slots.0.teacher.name', 'Synthetic Teacher');
        $this->putJson($url, $otherScope + ['cells' => [['day' => 3] + $cell, $cell]])->assertConflict()
            ->assertJsonPath('message', 'Teacher already assigned to Grade 4 · A for Mathematics at this time.');
        $this->assertDatabaseCount('timetable_slots', 2);
        DB::table('teaching_assignments')->where('section_id', $other)->update(['staff_id' => $staff[1]]);
        $this->putJson($url, $otherScope + ['cells' => [$cell]])->assertOk();
        DB::table('teaching_assignments')->where('section_id', $other)->update(['staff_id' => $staff[0]]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson($url.'?'.http_build_query($scope))->assertOk()->assertJsonPath('data.slots.0.conflict', true);
        $this->getJson($url.'?'.http_build_query(['session_id' => $scope['session_id'], 'staff_id' => $staff[0]]))
            ->assertOk()->assertJsonCount(3, 'data.slots');
        $this->putJson($url, $scope + ['cells' => [$cell]])->assertOk();
        $this->assertFalse(collect(DB::getQueryLog())->contains(fn ($entry) => preg_match('/^\s*(insert|update|delete)\b/i', $entry['query']) === 1));
        DB::disableQueryLog();

        DB::table('staff')->where('id', $staff[0])->update(['status' => 'inactive']);
        $this->getJson($url.'?'.http_build_query($scope))->assertOk()->assertJsonPath('data.slots.0.no_teacher', true)
            ->assertJsonPath('data.slots.0.teacher', null)->assertJsonPath('data.slots.0.conflict', false);
        $this->putJson($url, $scope + ['cells' => [['subject_id' => null] + $cell]])->assertOk()->assertJsonCount(1, 'data.slots');
        $this->assertDatabaseHas('timetable_slots', ['day' => 2, 'section_id' => $scope['section_id']]);
    }

    public function test_invalid_cells_and_scope_are_rejected_atomically(): void
    {
        [$school, $url, $scope, $cell, , $staff, , $break] = $this->fixture();
        [, , $foreign, $foreignCell] = $this->fixture();
        $this->member($school, 'admin');
        foreach ([
            [$cell, $cell], array_fill(0, 85, $cell), [['day' => 7] + $cell],
            [['timetable_period_id' => $break] + $cell], [['subject_id' => 999] + $cell],
            [['timetable_period_id' => $foreignCell['timetable_period_id']] + $cell],
        ] as $cells) {
            $this->putJson($url, $scope + compact('cells'))->assertUnprocessable();
        }
        foreach ($foreign as $key => $value) {
            $this->putJson($url, [$key => $value] + $scope + ['cells' => [$cell]])->assertUnprocessable();
        }
        $unlinked = DB::table('sections')->insertGetId(['school_id' => $school->id, 'title' => 'C']);
        $this->putJson($url, ['section_id' => $unlinked] + $scope + ['cells' => [$cell]])->assertUnprocessable();
        foreach (['grades' => 'grade_id', 'sections' => 'section_id', 'school_sessions' => 'session_id'] as $table => $key) {
            $row = DB::table($table)->where('id', $scope[$key]);
            $row->update(['status' => 'inactive']);
            $this->putJson($url, $scope + ['cells' => [$cell]])->assertUnprocessable();
            $row->update(['status' => 'active']);
        }
        DB::table('staff')->where('id', $staff[0])->update(['status' => 'inactive']);
        $this->putJson($url, $scope + ['cells' => [$cell]])->assertUnprocessable()->assertJsonValidationErrors('cells.0.subject_id');
        DB::table('teaching_assignments')->where('school_id', $school->id)->delete();
        $this->putJson($url, $scope + ['cells' => [$cell]])->assertUnprocessable();
        $this->assertDatabaseCount('timetable_slots', 0);
    }

    public function test_access_is_branch_scoped_and_grace_prevents_writes(): void
    {
        $this->getJson('/api/schools/1/timetable')->assertUnauthorized();
        $this->putJson('/api/schools/1/timetable')->assertUnauthorized();
        [$school, $url, $scope, $cell] = $this->fixture();
        $read = $url.'?'.http_build_query($scope);
        $input = $scope + ['cells' => [$cell]];
        foreach (['owner' => 200, 'group_admin' => 200, 'teacher' => 403, 'account' => 403, 'student' => 403] as $role => $status) {
            $this->member($school, $role);
            $this->getJson($read)->assertStatus($status);
            $this->putJson($url, $input)->assertForbidden();
        }
        $this->member(School::factory()->create(), 'admin');
        $this->getJson($read)->assertNotFound();
        $this->putJson($url, $input)->assertNotFound();
        $this->member($school, 'admin');
        $module = DB::table('modules')->where('slug', 'timetable')->value('id');
        $switch = ['school_id' => $school->id, 'module_id' => $module];
        DB::table('school_modules')->insert($switch + ['is_enabled' => false]);
        $this->getJson($read)->assertForbidden();
        $this->putJson($url, $input)->assertForbidden();
        DB::table('school_modules')->where($switch)->delete();
        $plan = DB::table('plans')->insertGetId(['slug' => 'slots-grace', 'name' => 'Synthetic']);
        foreach (DB::table('modules')->whereIn('slug', ['academics', 'timetable'])->pluck('id') as $id) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $id]);
        }
        DB::table('school_subscriptions')->insert(['school_group_id' => $school->group_id, 'plan_id' => $plan,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->getJson($read)->assertOk();
        $this->putJson($url, $input)->assertForbidden();
    }

    public function test_cell_unique_constraint_and_reversible_migration(): void
    {
        [, $url, $scope, $cell] = $this->fixture();
        if (DB::getDriverName() === 'sqlite') {
            $migration = require database_path('migrations/2026_12_13_000000_create_timetable_slots.php');
            $migration->down();
            $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('timetable_slots'));
            $migration->up();
        }
        $this->putJson($url, $scope + ['cells' => [$cell]])->assertOk();
        $slot = (array) DB::table('timetable_slots')->first();
        unset($slot['id']);
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);
        DB::table('timetable_slots')->insert($slot);
    }

    private function fixture(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Synthetic', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $this->member($school, 'admin');
        $branch = ['school_id' => $school->id];
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Grade 4']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $other = DB::table('sections')->insertGetId($branch + ['title' => 'B']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Mathematics']);
        $session = DB::table('school_sessions')->insertGetId($branch + ['title' => 'Demo', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        $department = DB::table('departments')->insertGetId($branch + ['title' => 'Academic']);
        $designation = DB::table('designations')->insertGetId($branch + ['title' => 'Instructor']);
        $staff = [];
        foreach ([1, 2] as $i) {
            $staff[] = DB::table('staff')->insertGetId($branch + ['department_id' => $department, 'designation_id' => $designation,
                'staff_no' => "T-$i", 'first_name' => 'Synthetic', 'last_name' => 'Teacher', 'gender' => 'female',
                'birth_date' => '1990-01-01', 'joining_date' => '2026-01-01']);
        }
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        foreach ([$section, $other] as $id) {
            $class = $branch + ['grade_id' => $grade, 'section_id' => $id];
            DB::table('grade_section')->insert($class);
            DB::table('teaching_assignments')->insert($class + ['school_session_id' => $session, 'subject_id' => $subject, 'staff_id' => $staff[0]]);
        }
        $period = DB::table('timetable_periods')->insertGetId($branch + [
            'position' => 1, 'name' => 'Period 1', 'starts_at' => '08:00', 'ends_at' => '08:45', 'is_break' => false]);
        $break = DB::table('timetable_periods')->insertGetId($branch + [
            'position' => 2, 'name' => 'Break', 'starts_at' => '08:45', 'ends_at' => '09:00', 'is_break' => true]);
        return [$school, "/api/schools/{$school->id}/timetable",
            ['session_id' => $session, 'grade_id' => $grade, 'section_id' => $section],
            ['day' => 1, 'timetable_period_id' => $period, 'subject_id' => $subject], $other, $staff, $period, $break];
    }

    private function member(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        if (in_array($role, ['owner', 'group_admin'], true)) {
            DB::table('school_group_user')->insert(['school_group_id' => $school->group_id, 'user_id' => $user->id,
                'role' => $role, 'is_active' => true]);
        } else {
            app(SchoolRoles::class)->ensureDefaults($school);
            $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
            setPermissionsTeamId($school->id);
            $user->assignRole(Role::where('team_id', $school->id)->where('name', $role)->firstOrFail());
        }
        $this->actingAs($user);

        return $user;
    }
}
