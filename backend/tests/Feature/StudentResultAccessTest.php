<?php

namespace Tests\Feature;

use App\Models\ExamResultRelease;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CalculateExamGrade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentResultAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_linked_student_sees_and_prints_only_their_released_results(): void
    {
        [$school, $user, $release, $other, $draft] = $this->fixture();
        $url = "/admin/branches/{$school->id}/my-results";
        $this->withoutVite()->actingAs($user)->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')->has('studentResults.results', 1)->where('studentResults.results.0.id', $release->id)
            ->where('studentResults.results.0.student.name', 'Own Student')->where('studentResults.results.0.student.overall.grade', 'A+')
            ->missing('studentResults.results.0.student.guardian')->missing('studentResults.results.0.student.student_id')
            ->missing('studentResults.results.0.released_by')->where('studentResults.print', false));
        $this->get($url)->assertDontSee('Other Student')->assertDontSee('Draft exam');
        $this->get($url.'?print='.$release->id)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('studentResults.print', true)->has('studentResults.results', 1)->where('studentResults.results.0.id', $release->id));
        $this->get($url.'?print='.$other->id)->assertNotFound();
        $this->get($url.'?print='.$draft->id)->assertNotFound();
        $this->get($url.'?student_id=999')->assertUnprocessable();
    }

    public function test_direct_access_ends_when_release_enrollment_or_account_access_ends(): void
    {
        [$school, $user, $release, , , $enrollment] = $this->fixture();
        $url = "/admin/branches/{$school->id}/my-results";
        $this->get($url)->assertRedirect();
        $this->withoutVite()->actingAs($user);
        $print = $url.'?print='.$release->id;
        $foreign = School::factory()->create();
        $this->get("/admin/branches/{$foreign->id}/my-results")->assertNotFound();
        $release->update(['withdrawn_at' => now()]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page->has('studentResults.results', 0));
        $this->get($print)->assertNotFound();
        $release->update(['withdrawn_at' => null]);
        DB::table('enrollments')->where('id', $enrollment)->update(['ended_on' => today()->subDay()]);
        $this->get($print)->assertNotFound();
        DB::table('enrollments')->where('id', $enrollment)->update(['ended_on' => today()->toDateString()]);
        $this->get($print)->assertOk();
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'exams')->value('id')]);
        $this->get($print)->assertForbidden();
        DB::table('school_modules')->where('school_id', $school->id)->delete();
        $user->schools()->updateExistingPivot($school->id, ['student_id' => null]);
        $this->get($print)->assertNotFound();
        $user->schools()->updateExistingPivot($school->id, ['role' => 'teacher']);
        $this->get($print)->assertForbidden();
    }

    private function fixture(): array
    {
        $school = School::factory()->create();
        $branch = ['school_id' => $school->id];
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create();
        $student = Student::factory()->create($branch + ['first_name' => 'Own', 'last_name' => 'Student']);
        $other = Student::factory()->create($branch + ['first_name' => 'Other', 'last_name' => 'Student']);
        $user->schools()->attach($school, ['role' => 'student', 'student_id' => $student->id, 'is_active' => true]);
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Grade 4']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Mathematics']);
        $group = $branch + ['grade_id' => $grade, 'section_id' => $section];
        DB::table('grade_section')->insert($group);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        $session = DB::table('school_sessions')->insertGetId($branch + ['title' => '2026–27', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        foreach ([$student, $other] as $person) {
            $enrollments[$person->id] = DB::table('enrollments')->insertGetId($group + ['student_id' => $person->id,
                'academic_year' => '2026-2027', 'enrolled_on' => today()->toDateString()]);
        }
        $releases = [];
        foreach (['Released exam', 'Other exam', 'Draft exam'] as $name) {
            $exam = DB::table('exams')->insertGetId($branch + ['name' => $name, 'school_session_id' => $session, 'created_by_user_id' => $admin->id]);
            $examSubject = DB::table('exam_subjects')->insertGetId($branch + ['exam_id' => $exam, 'grade_id' => $grade, 'subject_id' => $subject, 'max_marks' => 100]);
            $person = $name === 'Other exam' ? $other : $student;
            DB::table('exam_marks')->insert($branch + ['exam_subject_id' => $examSubject, 'student_id' => $person->id,
                'enrollment_id' => $enrollments[$person->id], 'marks' => 95, 'marked_by_user_id' => $admin->id]);
            $releases[] = ExamResultRelease::create($group + ['exam_id' => $exam, 'version' => 1, 'released_at' => now(),
                'withdrawn_at' => $name === 'Draft exam' ? now() : null, 'released_by_user_id' => $admin->id,
                'student_ids' => $name === 'Released exam' ? [$student->id, $other->id] : [$person->id],
                'student_count' => $name === 'Released exam' ? 2 : 1, 'subject_count' => 1,
                'scale' => CalculateExamGrade::legend(), 'results_hash' => str_repeat('a', 64)]);
        }

        return [$school, $user, ...$releases, $enrollments[$student->id]];
    }
}
