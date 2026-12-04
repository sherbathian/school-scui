<?php

namespace Tests\Feature;

use App\Models\ExamResultRelease;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\CalculateExamGrade;
use App\Services\GuardianResultAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GuardianReleasedResultTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/guardian-results';

    public function test_guardian_sees_two_linked_students_and_can_print_only_one_at_a_time(): void
    {
        [, $user, $release, $otherRelease, $withdrawn, , $student, $other] = $this->fixture();
        $this->get(self::URL)->assertRedirect();
        $this->withoutVite()->actingAs($user)->get('/dashboard')->assertSee(route('admin.guardian.results'));
        $this->get(self::URL)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/GuardianResults')->has('results', 2)
                ->where('results.0.id', $release->id)->where('results.1.id', $release->id)
                ->where('results.0.student.name', 'Own Student')->where('results.1.student.name', 'Second Student')
                ->missing('results.0.student.guardian')->missing('results.0.student.enrollment_id')
                ->missing('results.0.released_by_user_id')->where('print', false));
        $this->get($this->printUrl($release, $student))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('print', true)->has('results', 1)->where('results.0.student.overall.grade', 'A+'));
        $this->get($this->printUrl($release, $other))->assertNotFound();
        $this->get($this->printUrl($otherRelease, $student))->assertNotFound();
        $this->get($this->printUrl($withdrawn, $student))->assertNotFound();
        $this->get($this->printUrl($release, Student::factory()->create()))->assertNotFound();

        $release->update(['withdrawn_at' => now()]);
        $this->get($this->printUrl($release, $student))->assertNotFound();
        $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->has('results', 0));
    }

    public function test_guardian_print_rechecks_enrollment_module_account_and_revocation(): void
    {
        [$school, $user, $release, , , $enrollment, $student] = $this->fixture();
        $this->withoutVite()->actingAs($user);
        $print = $this->printUrl($release, $student);
        DB::table('enrollments')->where('id', $enrollment)->update(['ended_on' => today()->subDay()]);
        $this->get($print)->assertNotFound();
        DB::table('enrollments')->where('id', $enrollment)->update(['ended_on' => today()->toDateString()]);
        $this->get($print)->assertOk();
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'exams')->value('id')]);
        $this->get($print)->assertNotFound();
        DB::table('school_modules')->where('school_id', $school->id)->delete();
        $user->forceFill(['is_active' => false])->save();
        $this->get($print)->assertForbidden();
        $user->forceFill(['is_active' => true])->save();

        $link = DB::table('verified_guardian_account_links')->where('student_id', $student->id)->first();
        app(GuardianResultAccess::class)->revoke($school->id, $link->guardian_id, $link->id, User::factory()->create());
        $this->get($print)->assertNotFound();
        $this->get(self::URL)->assertInertia(fn (Assert $page) => $page->has('results', 1)
            ->where('results.0.student.name', 'Second Student'));
    }

    private function printUrl(ExamResultRelease $release, Student $student): string
    {
        return self::URL."?print={$release->id}&student_id={$student->id}";
    }

    private function fixture(): array
    {
        $school = School::factory()->create();
        $branch = ['school_id' => $school->id];
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create();
        $student = Student::factory()->create($branch + ['first_name' => 'Own', 'last_name' => 'Student']);
        $other = Student::factory()->create($branch + ['first_name' => 'Other', 'last_name' => 'Student']);
        $guardian = DB::table('guardians')->insertGetId($branch + ['guardian_name' => 'Synthetic guardian']);
        $linked = Student::factory()->create($branch + ['first_name' => 'Second', 'last_name' => 'Student', 'guardian_id' => $guardian]);
        $student->update(['guardian_id' => $guardian]);
        foreach ([$student, $linked] as $child) {
            app(GuardianResultAccess::class)->verify($school->id, $guardian, $child->id, $user->id, $admin);
        }
        $grade = DB::table('grades')->insertGetId($branch + ['title' => 'Grade 4']);
        $section = DB::table('sections')->insertGetId($branch + ['title' => 'A']);
        $subject = DB::table('subjects')->insertGetId($branch + ['title' => 'Mathematics']);
        $group = $branch + ['grade_id' => $grade, 'section_id' => $section];
        DB::table('grade_section')->insert($group);
        DB::table('grade_subject')->insert($branch + ['grade_id' => $grade, 'subject_id' => $subject]);
        $session = DB::table('school_sessions')->insertGetId($branch + ['title' => '2026–27', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        foreach ([$student, $other, $linked] as $person) {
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
                'student_ids' => $name === 'Released exam' ? [$student->id, $other->id, $linked->id] : [$person->id],
                'student_count' => $name === 'Released exam' ? 3 : 1, 'subject_count' => 1,
                'scale' => CalculateExamGrade::legend(), 'results_hash' => str_repeat('a', 64)]);
        }

        return [$school, $user, ...$releases, $enrollments[$student->id], $student, $other, $linked];
    }
}
