<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TimetableSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_and_saved_setup_reads_and_identical_saves_write_nothing(): void
    {
        $this->getJson('/api/schools/1/timetable/setup')->assertUnauthorized();
        $this->putJson('/api/schools/1/timetable/setup', $this->input())->assertUnauthorized();
        [$school, $url] = $this->branchSetup();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson($url)->assertExactJson(['data' => ['school_days' => [1, 2, 3, 4, 5, 6], 'uses_default_school_days' => true, 'periods' => []]]);
        $this->assertNoWrites();
        $input = $this->input();
        $data = $this->putJson($url, $input)->assertOk()->json('data');
        $this->assertSame([1, 2], array_column($data['periods'], 'position'));
        $this->assertSame([1, 5], $data['school_days']);
        $this->assertFalse($data['uses_default_school_days']);
        $this->travel(1)->minutes();
        DB::flushQueryLog();
        $this->getJson($url)->assertExactJson(['data' => $data]);
        $this->putJson($url, ['school_days' => $data['school_days'], 'periods' => $data['periods']])->assertExactJson(['data' => $data]);
        $this->assertNoWrites();
        DB::disableQueryLog();
        $this->assertDatabaseHas('timetable_settings', ['school_id' => $school->id]);
    }

    public function test_periods_can_be_reordered_renamed_added_and_removed_without_replacing_ids(): void
    {
        [$school, $url] = $this->branchSetup();
        $input = $this->input();
        $rows = $this->putJson($url, $input)->assertOk()->json('data.periods');
        $input['periods'] = [
            array_replace($rows[1], $input['periods'][0]),
            array_replace($rows[0], $input['periods'][1]),
            ['name' => 'Period 3', 'starts_at' => '09:00', 'ends_at' => '09:30', 'is_break' => false],
        ];
        $this->putJson($url, $input)->assertOk()->assertJsonPath('data.periods.0.id', $rows[1]['id'])
            ->assertJsonPath('data.periods.1.id', $rows[0]['id'])->assertJsonCount(3, 'data.periods');
        $removed = array_pop($input['periods']);
        $this->putJson($url, ['periods' => [$input['periods'][0], ['id' => $rows[1]['id']] + $input['periods'][1]]] + $input)
            ->assertUnprocessable()->assertJsonValidationErrors('periods.1.id');
        $third = DB::table('timetable_periods')->where('name', $removed['name'])->value('id');
        $branch = ['school_id' => $school->id];
        $class = $branch + ['grade_id' => DB::table('grades')->insertGetId($branch + ['title' => 'Grade 4']),
            'section_id' => DB::table('sections')->insertGetId($branch + ['title' => 'A'])];
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Mathematics']);
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => 'Demo', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        DB::table('grade_section')->insert($class);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $class['grade_id'], 'subject_id' => $subject]);
        $slot = DB::table('timetable_slots')->insertGetId($class + ['school_session_id' => $session,
            'subject_id' => $subject, 'day' => 1, 'timetable_period_id' => $third]);
        $this->putJson($url, ['periods' => [...$input['periods'], ['id' => $third, 'ends_at' => '09:40'] + $removed]] + $input)
            ->assertOk()->assertJsonPath('data.periods.2.ends_at', '09:40');
        $this->putJson($url, $input)->assertConflict()->assertJsonPath('message', 'A period used by the timetable cannot be removed.');
        $this->assertDatabaseCount('timetable_periods', 3);
        DB::table('timetable_slots')->where('id', $slot)->delete();
        $this->putJson($url, $input)->assertOk()->assertJsonCount(2, 'data.periods');
        $this->assertDatabaseMissing('timetable_periods', ['id' => $third]);
    }

    public function test_invalid_setup_is_rejected_without_writes(): void
    {
        [, $foreignUrl] = $this->branchSetup();
        $foreign = $this->putJson($foreignUrl, $this->input())->assertOk()->json('data.periods.0.id');
        [$school, $url] = $this->branchSetup();
        $input = $this->input();
        $periods = $input['periods'];
        foreach ([[], [8], [1, 1]] as $days) {
            $this->putJson($url, ['school_days' => $days] + $input)->assertUnprocessable();
        }
        foreach ([[], array_fill(0, 13, $periods[0]), [$periods[1]], array_reverse($periods)] as $invalid) {
            $this->putJson($url, ['periods' => $invalid] + $input)->assertUnprocessable();
        }
        foreach ([
            ['name' => 'Period 1'], ['name' => ''], ['name' => str_repeat('a', 41)],
            ['ends_at' => '08:40'], ['starts_at' => '08:39'], ['starts_at' => '8:40'], ['id' => $foreign],
        ] as $changes) {
            $this->putJson($url, ['periods' => [$periods[0], $changes + $periods[1]]] + $input)->assertUnprocessable();
        }
        $this->assertDatabaseMissing('timetable_settings', ['school_id' => $school->id]);
        $this->assertDatabaseMissing('timetable_periods', ['school_id' => $school->id]);
    }

    public function test_branch_roles_and_module_switches_are_enforced(): void
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Synthetic', 'slug' => 'timetable-fixture']);
        $school = School::factory()->create(['group_id' => $group, 'status' => 'active', 'verified_at' => now()]);
        [, $url, $admin] = $this->branchSetup(school: $school);
        $this->assertTrue($admin->hasSchoolPermission($school, 'timetable.view'));
        $this->assertTrue($admin->hasSchoolPermission($school, 'timetable.manage'));
        $this->assertContains('timetable', $admin->schoolhouseOperationModules($school));
        $this->putJson($url, $this->input())->assertOk();

        $this->branchSetup();
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, $this->input())->assertNotFound();
        foreach (['teacher', 'account', 'student'] as $role) {
            [, , $user] = $this->branchSetup($role, $school);
            $this->assertFalse($user->hasSchoolPermission($school, 'timetable.view'));
            $this->assertFalse($user->hasSchoolPermission($school, 'timetable.manage'));
            $this->assertSame($role === 'teacher', in_array('timetable', $user->schoolhouseOperationModules($school), true));
            $this->getJson($url)->assertForbidden();
            $this->putJson($url, $this->input())->assertForbidden();
        }
        foreach (['owner', 'group_admin', 'group_accountant', 'group_viewer'] as $role) {
            $user = User::factory()->create(['is_active' => true]);
            DB::table('school_group_user')->insert(['school_group_id' => $group, 'user_id' => $user->id, 'role' => $role, 'is_active' => true]);
            $canRead = in_array($role, ['owner', 'group_admin'], true);
            $this->assertSame($canRead, in_array('timetable', $user->schoolhouseOperationModules($school), true));
            $this->actingAs($user)->getJson($url)->assertStatus($canRead ? 200 : 403);
            $this->putJson($url, $this->input())->assertForbidden();
            if ($role === 'owner') {
                $user->schools()->attach($school, ['role' => 'admin', 'is_active' => true]);
                setPermissionsTeamId($school->id);
                $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', 'admin')->firstOrFail());
                $this->putJson($url, $this->input())->assertOk();
            }
        }

        $module = DB::table('modules')->where('slug', 'timetable')->value('id');
        DB::table('school_modules')->insert(['school_id' => $school->id, 'module_id' => $module, 'is_enabled' => false]);
        $this->actingAs($admin)->getJson($url)->assertForbidden();
        $this->putJson($url, $this->input())->assertForbidden();
        DB::table('school_modules')->where('school_id', $school->id)->delete();

        $plan = DB::table('plans')->insertGetId(['slug' => 'timetable-grace', 'name' => 'Synthetic']);
        foreach (DB::table('modules')->whereIn('slug', ['academics', 'timetable'])->pluck('id') as $id) {
            DB::table('plan_modules')->insert(['plan_id' => $plan, 'module_id' => $id]);
        }
        DB::table('school_subscriptions')->insert(['school_group_id' => $group, 'plan_id' => $plan,
            'starts_at' => now()->subDays(2), 'ends_at' => now()->subDay()]);
        $this->getJson($url)->assertOk();
        $this->putJson($url, $this->input())->assertForbidden();
    }

    public function test_migration_is_reversible_on_sqlite_and_registers_only_the_target_plans_and_roles(): void
    {
        [$school] = $this->branchSetup();
        $tiers = ['custom', 'growth', 'standard', 'starter', 'trial'];
        foreach ([...$tiers, 'timetable-other'] as $slug) {
            DB::table('plans')->insertOrIgnore(['slug' => $slug, 'name' => $slug]);
        }
        $migration = require database_path('migrations/2026_12_12_000000_create_timetable_setup_and_register_access.php');
        if (DB::getDriverName() === 'sqlite') {
            $migration->down();
            $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('timetable_settings'));
            $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('timetable_periods'));
            $this->assertDatabaseMissing('modules', ['slug' => 'timetable']);
            $this->assertDatabaseMissing('permissions', ['name' => 'timetable.view']);
        }
        $migration->up();
        $migration->up();
        $module = DB::table('modules')->where('slug', 'timetable')->value('id');
        $this->assertSame($tiers, DB::table('plan_modules')->join('plans', 'plans.id', '=', 'plan_modules.plan_id')
            ->where('module_id', $module)->orderBy('plans.slug')->pluck('plans.slug')->all());
        foreach (['admin' => ['timetable.manage', 'timetable.view'], 'teacher' => []] as $name => $expected) {
            $this->assertSame($expected, Role::where('team_id', $school->id)->where('name', $name)->firstOrFail()
                ->permissions()->where('name', 'like', 'timetable.%')->orderBy('name')->pluck('name')->all());
        }
    }

    private function branchSetup(string $role = 'admin', ?School $school = null): array
    {
        $school ??= School::factory()->create();
        $user = User::factory()->create(['is_active' => true]);
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
        $this->actingAs($user);

        return [$school, "/api/schools/{$school->id}/timetable/setup", $user];
    }

    private function input(): array
    {
        return ['school_days' => [1, 5], 'periods' => [
            ['name' => 'Period 1', 'starts_at' => '08:00', 'ends_at' => '08:40', 'is_break' => false],
            ['name' => 'Break', 'starts_at' => '08:40', 'ends_at' => '09:00', 'is_break' => true],
        ]];
    }

    private function assertNoWrites(): void
    {
        $this->assertFalse(collect(DB::getQueryLog())->contains(fn ($entry) =>
            preg_match('/^\s*(insert|update|delete|replace)\b/i', $entry['query']) === 1));
    }
}
