<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Staff;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StaffAttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_is_read_only_until_saved_and_identical_retries_keep_the_last_editor(): void
    {
        $school = School::factory()->create();
        $staff = $this->staff($school, ['joining_date' => today(), 'status' => 'active']);
        $url = "/api/schools/{$school->id}/staff-attendance";
        $payload = ['attendance_date' => today()->toDateString(), 'records' => [
            ['staff_id' => $staff->id, 'status' => 'present', 'note' => '<b>Demo</b>'],
        ]];
        $admin = $this->member($school, 'admin');
        $this->actingAs($admin)->getJson($url.'?attendance_date='.$payload['attendance_date'])
            ->assertOk()->assertJsonPath('data.0.status', null);
        $this->assertDatabaseCount('staff_attendance_records', 0);
        $this->putJson($url, $payload)->assertOk()->assertJsonPath('data.0.note', '<b>Demo</b>');
        $original = DB::table('staff_attendance_records')->first();
        $second = $this->member($school, 'admin');
        $this->travel(1)->seconds();
        $this->actingAs($second)->putJson($url, $payload)->assertOk();
        $this->assertEquals($original, DB::table('staff_attendance_records')->first());
        $payload['records'][0]['status'] = 'leave';
        $this->putJson($url, $payload)->assertOk()->assertJsonPath('data.0.status', 'leave');
        $this->assertDatabaseCount('staff_attendance_records', 1);
        $this->assertDatabaseHas('staff_attendance_records', ['staff_id' => $staff->id, 'status' => 'leave', 'marked_by_user_id' => $second->id, 'note' => '<b>Demo</b>']);
    }

    public function test_register_rejects_invalid_dates_status_notes_and_staff_sets(): void
    {
        $school = School::factory()->create();
        $staff = $this->staff($school, ['status' => 'active', 'joining_date' => today()]);
        $inactive = $this->staff($school, ['status' => 'inactive']);
        $foreign = $this->staff(School::factory()->create());
        $this->actingAs($this->member($school, 'admin'));
        $url = "/api/schools/{$school->id}/staff-attendance";
        $record = ['staff_id' => $staff->id, 'status' => 'present'];
        $payload = ['attendance_date' => today()->toDateString(), 'records' => [$record]];
        foreach ([today()->addDay()->toDateString(), 'bad-date'] as $date) {
            $this->putJson($url, array_replace($payload, ['attendance_date' => $date]))->assertUnprocessable()->assertJsonValidationErrors('attendance_date');
        }
        foreach ([
            [[], 'records'], [[$record, $record], 'records.0.staff_id'],
            [[array_replace($record, ['staff_id' => $foreign->id])], 'records'],
            [[array_replace($record, ['staff_id' => $inactive->id])], 'records'],
            [[array_replace($record, ['status' => 'invalid'])], 'records.0.status'],
            [[array_replace($record, ['note' => str_repeat('a', 201)])], 'records.0.note'],
        ] as [$records, $field]) {
            $this->putJson($url, array_replace($payload, ['records' => $records]))->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->assertDatabaseCount('staff_attendance_records', 0);
    }

    public function test_staff_attendance_access_is_scoped_and_owners_only_write_through_a_branch_admin_role(): void
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => 'demo']);
        $school = School::factory()->create(['group_id' => $group]);
        $url = "/api/schools/{$school->id}/staff-attendance";
        $date = today()->toDateString();
        $payload = ['attendance_date' => $date, 'records' => []];
        $this->getJson($url)->assertUnauthorized();
        $this->putJson($url, $payload)->assertUnauthorized();
        foreach (['owner', 'group_admin', 'group_accountant', 'group_viewer'] as $role) {
            $user = User::factory()->create(['is_active' => true]);
            DB::table('school_group_user')->insert(['school_group_id' => $group, 'user_id' => $user->id, 'role' => $role, 'is_active' => true]);
            $canView = in_array($role, ['owner', 'group_admin'], true);
            $this->assertSame($canView, $user->hasSchoolPermission($school, 'staff_attendance.view'));
            $this->assertFalse($user->hasSchoolPermission($school, 'staff_attendance.manage'));
            $this->actingAs($user)->getJson($url.'?attendance_date='.$date)->assertStatus($canView ? 200 : 403);
            $this->putJson($url, $payload)->assertForbidden();
            if ($role === 'owner') {
                $expected = DB::table('permissions')->where('guard_name', 'web')->where('name', 'not like', 'platform.%')
                    ->whereNotIn('name', ['users.view', 'users.create', 'users.update', 'users.delete', 'staff_attendance.manage', 'exams.manage', 'exam_marks.manage', 'exam_results.release', 'teaching.manage', 'timetable.manage', 'certificates.manage'])
                    ->pluck('name')->sort()->values()->all();
                $this->assertSame($expected, collect($user->permissionsForSchool($school))->sort()->values()->all());
                $this->assign($user, $school, 'admin');
                $this->putJson($url, $payload)->assertOk();
            }
        }
        foreach (['teacher', 'account', 'student'] as $role) {
            $this->actingAs($this->member($school, $role))->getJson($url)->assertForbidden();
            $this->putJson($url, $payload)->assertForbidden();
        }
        $this->actingAs($this->member(School::factory()->create(), 'admin'))->getJson($url)->assertNotFound();
        $this->putJson($url, $payload)->assertNotFound();

        $admin = $this->member($school, 'admin');
        $this->assertTrue($admin->hasSchoolPermission($school, 'staff_attendance.view'));
        $this->assertTrue($admin->hasSchoolPermission($school, 'staff_attendance.manage'));
        DB::table('school_modules')->insert(['school_id' => $school->id,
            'module_id' => DB::table('modules')->where('slug', 'attendance')->value('id'), 'is_enabled' => false]);
        $this->actingAs($admin)->getJson($url)->assertForbidden();
        $this->putJson($url, $payload)->assertForbidden();
    }

    public function test_attendance_stays_writable_during_grace_and_the_database_rejects_duplicates(): void
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Grace', 'slug' => 'grace']);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $plan = DB::table('plans')->insertGetId(['name' => 'Grace', 'slug' => 'grace']);
        DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => DB::table('modules')->where('slug', 'attendance')->value('id')]);
        DB::table('school_subscriptions')->insert([
            'school_group_id' => $group, 'plan_id' => $plan, 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay(),
        ]);
        $staff = $this->staff($school, ['status' => 'active', 'joining_date' => today()]);
        $this->staff($school, ['status' => 'active', 'joining_date' => today()->addDay()]);
        $this->actingAs($this->member($school, 'admin'))->putJson("/api/schools/{$school->id}/staff-attendance", [
            'attendance_date' => today()->toDateString(),
            'records' => [['staff_id' => $staff->id, 'status' => 'late']],
        ])->assertOk()->assertJsonCount(1, 'data');

        $record = (array) DB::table('staff_attendance_records')->first();
        unset($record['id']);
        $this->assertThrows(fn () => DB::table('staff_attendance_records')->insert($record), UniqueConstraintViolationException::class);
    }

    public function test_migration_rolls_back_and_reapplies_with_idempotent_role_grants(): void
    {
        $school = School::factory()->create();
        $roles = collect(['admin', 'school_admin', 'owner', 'group_admin', 'teacher'])->mapWithKeys(fn ($name) => [
            $name => Role::create(['name' => $name, 'team_id' => $school->id, 'guard_name' => 'web']),
        ]);
        $migration = require database_path('migrations/2026_12_05_000000_create_staff_attendance_records_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            try {
                $this->assertFalse(Schema::hasTable('staff_attendance_records'));
                $this->assertDatabaseMissing('permissions', ['name' => 'staff_attendance.view']);
                $this->assertDatabaseMissing('permissions', ['name' => 'staff_attendance.manage']);
            } finally {
                $migration->up();
            }
        }
        $migration->up();
        $this->assertTrue(Schema::hasTable('staff_attendance_records'));
        foreach ($roles as $name => $role) {
            $expected = match ($name) {
                'admin', 'school_admin' => ['staff_attendance.manage', 'staff_attendance.view'],
                'owner', 'group_admin' => ['staff_attendance.view'],
                default => [],
            };
            $this->assertSame($expected, $role->permissions()->orderBy('name')->pluck('name')->all());
        }
    }

    public function test_notes_round_trip_as_raw_plain_text(): void
    {
        $school = School::factory()->create();
        $staff = $this->staff($school, ['joining_date' => today(), 'status' => 'active']);
        $url = "/api/schools/{$school->id}/staff-attendance";
        $date = today()->toDateString();
        $note = "<script>alert('demo')</script> didn't run";
        $this->actingAs($this->member($school, 'admin'))->putJson($url, [
            'attendance_date' => $date,
            'records' => [['staff_id' => $staff->id, 'status' => 'present', 'note' => $note]],
        ])->assertOk()->assertJsonPath('data.0.note', $note);
        $this->getJson($url.'?attendance_date='.$date)->assertOk()->assertJsonPath('data.0.note', $note);
    }

    private function staff(School $school, array $attributes = []): Staff
    {
        $lookups = [];
        foreach (['designation' => 'designations', 'department' => 'departments'] as $name => $table) {
            $lookups[$name.'_id'] = DB::table($table)->insertGetId([
                'school_id' => $school->id, 'title' => ucfirst($name).fake()->unique()->numerify('###'),
            ]);
        }

        return Staff::factory()->for($school)->create($attributes + $lookups);
    }

    private function member(School $school, string $role): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->assign($user, $school, $role);

        return $user;
    }

    private function assign(User $user, School $school, string $role): void
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
    }
}
