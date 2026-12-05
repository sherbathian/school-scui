<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TeacherExamMarksTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_edit_assigned_register_and_assignment_removal_blocks_stale_saves(): void
    {
        [$school, $url, $selection, $rows, $teacher, $scope] = $this->register();
        $this->withoutVite()->actingAs($teacher);
        $this->get("/admin/branches/{$school->id}/operations?view=exams")->assertInertia(fn (Assert $page) => $page
            ->where('examMarks', 'teacher')->where('teacherMarkAssignments', [array_intersect_key($scope, array_flip([
                'school_session_id', 'grade_id', 'section_id', 'subject_id',
            ]))]));
        $this->getJson($url.'?'.http_build_query($selection))->assertOk()->assertJsonCount(3, 'data.students');
        $this->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $this->assertDatabaseHas('exam_marks', ['student_id' => $rows[0]['student_id'], 'marks' => 0, 'marked_by_user_id' => $teacher->id]);
        $this->assertDatabaseHas('exam_marks', ['student_id' => $rows[1]['student_id'], 'is_absent' => true]);

        $rows[0]['marks'] = '50';
        DB::table('teaching_assignments')->where($scope)->delete();
        DB::table('class_teacher_assignments')->insert(array_diff_key($scope, ['subject_id' => true]));
        $this->getJson($url.'?'.http_build_query($selection))->assertForbidden();
        $this->putJson($url, $selection + ['records' => $rows])->assertForbidden();
        $this->assertDatabaseHas('exam_marks', ['student_id' => $rows[0]['student_id'], 'marks' => 0]);
    }

    public function test_teacher_register_respects_scope_staff_and_module_state(): void
    {
        [$school, $url, $selection, $rows, $teacher, $scope, $exam] = $this->register();
        $this->actingAs($teacher);
        foreach (array_keys($selection) as $key) {
            $other = [$key => 999] + $selection;
            $this->getJson($url.'?'.http_build_query($other))->assertForbidden();
            $this->putJson($url, $other + ['records' => $rows])->assertForbidden();
        }
        [, $foreignUrl] = $this->register();
        $this->getJson($foreignUrl.'?'.http_build_query($selection))->assertNotFound();
        $anotherSession = DB::table('school_sessions')->insertGetId(['school_id' => $school->id,
            'title' => 'Other', 'starts_on' => '2027-09-01', 'ends_on' => '2028-06-30']);
        DB::table('exams')->where('id', $exam)->update(['school_session_id' => $anotherSession]);
        $read = $url.'?'.http_build_query($selection);
        $this->getJson($read)->assertForbidden();
        DB::table('exams')->where('id', $exam)->update(['school_session_id' => $scope['school_session_id']]);

        $staff = DB::table('staff')->where('id', $scope['staff_id']);
        foreach ([['status' => 'inactive'], ['user_id' => null]] as $change) {
            $staff->update($change);
            $this->getJson($read)->assertForbidden();
            $this->putJson($url, $selection + ['records' => $rows])->assertForbidden();
            $staff->update(['status' => 'active', 'user_id' => $teacher->id]);
        }
        foreach (['exams', 'academics'] as $module) {
            $switch = ['school_id' => $school->id, 'module_id' => DB::table('modules')->where('slug', $module)->value('id')];
            DB::table('school_modules')->insert($switch + ['is_enabled' => false]);
            $this->getJson($read)->assertForbidden();
            $this->putJson($url, $selection + ['records' => $rows])->assertForbidden();
            DB::table('school_modules')->where($switch)->delete();
        }
        $this->assertDatabaseCount('exam_marks', 0);
    }

    public function test_teachers_cannot_change_archived_or_released_marks(): void
    {
        [$school, $url, $selection, $rows, $teacher, , $exam] = $this->register();
        $admin = $this->admin($school);
        $rows[2]['marks'] = '75';
        $this->actingAs($teacher)->putJson($url, $selection + ['records' => $rows])->assertNoContent();
        $release = substr($url, 0, -5).'release';
        $this->postJson($release, $selection)->assertForbidden();
        $this->actingAs($admin)->postJson($release, $selection)->assertCreated();
        $rows[0]['marks'] = '50';
        $this->actingAs($teacher)->getJson($url.'?'.http_build_query($selection))->assertOk()
            ->assertJsonPath('data.locked', true);
        $this->putJson($url, $selection + ['records' => $rows])->assertConflict();
        $this->assertDatabaseHas('exam_marks', ['student_id' => $rows[0]['student_id'], 'marks' => 0]);
        DB::table('exams')->where('id', $exam)->update(['archived_at' => now()]);
        $this->putJson($url, $selection + ['records' => $rows])->assertConflict();
    }

    private function register(): array
    {
        $group = DB::table('school_groups')->insertGetId(['name' => 'Demo', 'slug' => fake()->unique()->slug()]);
        $school = School::factory()->create(['group_id' => $group, 'verified_at' => now()]);
        $branch = ['school_id' => $school->id];
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Demo']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Math']);
        $selection = ['grade_id' => $grade, 'section_id' => $section, 'subject_id' => $subject];
        DB::table('grade_section')->insert($branch + ['grade_id' => $grade, 'section_id' => $section]);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        $session = DB::table('school_sessions')->insertGetId($branch + [
            'title' => 'Demo', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30',
        ]);
        $exam = DB::table('exams')->insertGetId($branch + [
            'school_session_id' => $session, 'name' => 'Demo', 'created_by_user_id' => $this->admin($school)->id,
        ]);
        DB::table('exam_subjects')->insert($branch + ['exam_id' => $exam, 'grade_id' => $grade, 'subject_id' => $subject, 'max_marks' => 100]);
        $rows = [];
        foreach (range(1, 3) as $number) {
            $student = Student::factory()->create($branch + ['admission_number' => (string) $number]);
            $enrollment = DB::table('enrollments')->insertGetId($branch + [
                'student_id' => $student->id, 'grade_id' => $grade, 'section_id' => $section,
                'academic_year' => '2026-2027', 'enrolled_on' => today()->toDateString(),
            ]);
            $rows[] = ['student_id' => $student->id, 'enrollment_id' => $enrollment, 'marks' => $number === 1 ? '0' : null, 'is_absent' => $number === 2];
        }

        $teacher = $this->admin($school, 'teacher');
        $staff = DB::table('staff')->insertGetId($branch + [
            'user_id' => $teacher->id, 'staff_no' => 'T-01', 'first_name' => 'Synthetic', 'last_name' => 'Teacher',
            'designation_id' => DB::table('designations')->insertGetId($branch + ['title' => 'Instructor']),
            'department_id' => DB::table('departments')->insertGetId($branch + ['title' => 'Academic']),
            'gender' => 'female', 'birth_date' => '1990-01-01', 'joining_date' => '2026-01-01',
        ]);
        $scope = $branch + ['school_session_id' => $session, 'staff_id' => $staff] + $selection;
        DB::table('teaching_assignments')->insert($scope);

        return [$school, "/api/schools/{$school->id}/exams/$exam/marks", $selection, $rows, $teacher, $scope, $exam];
    }

    private function admin(School $school, string $role = 'admin'): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $this->assign($school, $user, $role);

        return $user;
    }

    private function assign(School $school, User $user, string $role): void
    {
        app(SchoolRoles::class)->ensureDefaults($school);
        $user->schools()->attach($school, ['role' => $role, 'is_active' => true]);
        setPermissionsTeamId($school->id);
        $user->assignRole(Role::query()->where('team_id', $school->id)->where('name', $role)->firstOrFail());
    }
}
