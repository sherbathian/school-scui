<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherTimetableTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_linked_teachers_get_their_own_timetable_and_workspace_access(): void
    {
        [$school, $url, $scope, , , $staff] = self::fixture();
        $teacher = self::member($school, 'teacher');
        $own = $url.'?session_id='.$scope['session_id'];
        $workspace = "/admin/branches/{$school->id}/operations?view=timetable";
        $this->withoutVite()->actingAs($teacher)->getJson($own)->assertForbidden();
        $this->get($workspace)->assertInertia(fn (Assert $page) => $page->where('timetableAccess', null));
        DB::table('staff')->where('id', $staff[0])->update(['user_id' => $teacher->id]);
        $this->getJson($own)->assertOk()->assertJsonCount(1, 'data.slots')->assertJsonPath('data.slots.0.class_title', 'Grade 4 · A')
            ->assertJsonMissingPath('data.staff_choices')->assertJsonMissingPath('data.subjects');
        $this->get($workspace)->assertInertia(fn (Assert $page) => $page->where('timetableAccess', 'own')
            ->where('allowedModules', ['attendance', 'notices', 'exams', 'timetable']));
        $this->assertFalse($teacher->hasSchoolPermission($school, 'timetable.view'));
        $this->getJson($own.'&staff_id='.$staff[1])->assertForbidden();
        $this->getJson($url.'?'.http_build_query($scope))->assertForbidden();
        $this->getJson($url.'/setup')->assertForbidden();
        $this->putJson($url, $scope + ['cells' => []])->assertForbidden();
        $this->putJson($url.'/setup', [])->assertForbidden();
        [$foreign, $foreignUrl, $foreignScope] = self::fixture();
        $this->getJson($foreignUrl.'?session_id='.$foreignScope['session_id'])->assertNotFound();

        DB::table('staff')->where('id', $staff[0])->update(['status' => 'inactive']);
        $this->getJson($own)->assertForbidden();
        DB::table('staff')->where('id', $staff[0])->update(['status' => 'active']);
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'timetable')->value('id')]);
        $this->getJson($own)->assertForbidden();

        $this->actingAs(self::member($foreign, 'admin'))
            ->getJson($foreignUrl.'?session_id='.$foreignScope['session_id'])->assertOk()->assertJsonCount(2, 'data.staff_choices');
    }

    public static function fixture(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Synthetic', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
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
        DB::table('timetable_slots')->insert($branch + ['school_session_id' => $session, 'grade_id' => $grade, 'section_id' => $section,
            'subject_id' => $subject, 'day' => 1, 'timetable_period_id' => $period]);
        DB::table('teaching_assignments')->where('section_id', $other)->update(['staff_id' => $staff[1]]);
        DB::table('timetable_slots')->insert($branch + ['school_session_id' => $session, 'grade_id' => $grade, 'section_id' => $other,
            'subject_id' => $subject, 'day' => 2, 'timetable_period_id' => $period]);
        $break = DB::table('timetable_periods')->insertGetId($branch + [
            'position' => 2, 'name' => 'Break', 'starts_at' => '08:45', 'ends_at' => '09:00', 'is_break' => true]);
        return [$school, "/api/schools/{$school->id}/timetable",
            ['session_id' => $session, 'grade_id' => $grade, 'section_id' => $section],
            ['day' => 1, 'timetable_period_id' => $period, 'subject_id' => $subject], $other, $staff, $period, $break];
    }

    public static function member(School $school, string $role): User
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
        return $user;
    }
}
