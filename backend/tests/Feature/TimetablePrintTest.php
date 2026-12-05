<?php

namespace Tests\Feature;

use App\Models\School;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimetablePrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_views_are_scoped_escaped_and_read_only(): void
    {
        [$school, , $scope, $cell, , $staff] = TeacherTimetableTest::fixture();
        $base = "/admin/branches/{$school->id}/timetable";
        $class = "$base/print?".http_build_query($scope);
        $teacherPath = "$base/print-teacher?session_id={$scope['session_id']}";
        $this->get($class)->assertRedirect();
        DB::table('subjects')->where('id', $cell['subject_id'])->update(['title' => '<b>Mathematics</b>']);
        foreach (['admin', 'owner', 'group_admin'] as $role) {
            $this->actingAs(TeacherTimetableTest::member($school, $role));
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($class)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
                ->assertSee($school->name)->assertSee('Demo')->assertSee('Grade 4 · A')->assertSee('Monday')
                ->assertSee('08:00')->assertSee('Break')->assertSee('Synthetic Teacher')->assertSee('<b>Mathematics</b>')
                ->assertDontSee('<b>Mathematics</b>', false);
            $this->get($teacherPath.'&staff_id='.$staff[0])->assertOk()->assertSee('Grade 4 · A')->assertDontSee('Grade 4 · B');
            $this->assertFalse(collect(DB::getQueryLog())->contains(fn ($entry) => preg_match('/^\s*(insert|update|delete)\b/i', $entry['query']) === 1));
            DB::disableQueryLog();
        }
        $teacher = TeacherTimetableTest::member($school, 'teacher');
        DB::table('staff')->where('id', $staff[0])->update(['user_id' => $teacher->id]);
        $this->actingAs($teacher)->get($teacherPath)->assertOk()->assertSee('Grade 4 · A')->assertDontSee('Grade 4 · B');
        $this->get($teacherPath.'&staff_id='.$staff[1])->assertForbidden();
        $this->get($class)->assertForbidden();
        foreach (['account', 'student'] as $role) {
            $this->actingAs(TeacherTimetableTest::member($school, $role))->get($class)->assertForbidden();
        }
        $this->actingAs(TeacherTimetableTest::member(School::factory()->create(), 'admin'))->get($class)->assertNotFound();
        DB::table('school_modules')->insert(['school_id' => $school->id, 'is_enabled' => false,
            'module_id' => DB::table('modules')->where('slug', 'timetable')->value('id')]);
        $this->actingAs(TeacherTimetableTest::member($school, 'admin'))->get($class)->assertForbidden();
    }
}
