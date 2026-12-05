<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamResultRelease;
use App\Services\BranchModules;
use App\Services\ExamResultsPreview;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use LengthException;

class ExamReportCardController
{
    private const SECTION_LIMIT = 200;

    private const PROVISIONAL_BANNER = 'PROVISIONAL, NOT RELEASED';

    public function __invoke(Request $request, int $school, int $exam, BranchModules $modules, ExamResultsPreview $preview): Response
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);
        $branch = $user->activeSchools()->findOrFail($school);
        abort_unless(! in_array($user->schoolAccessRole($branch), ['student', 'teacher'], true) && $user->hasSchoolPermission($branch, 'exam_marks.view'), 403);
        $modules->assertEnabled($school, 'exams');

        $record = Exam::query()->where('school_id', $school)->findOrFail($exam);
        $selection = $request->validate([
            'grade_id' => ['required', 'integer', 'min:1'],
            'section_id' => ['required', 'integer', 'min:1'],
            'student_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);
        $student = isset($selection['student_id']) ? (int) $selection['student_id'] : null;
        try {
            $results = $preview->build($record, $selection, $student, $student === null ? self::SECTION_LIMIT : null);
        } catch (LengthException $error) {
            return response($error->getMessage(), 422, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        $pupils = $branch->students()->with(['guardian' => fn ($query) => $query->where('school_id', $school)])
            ->whereKey($results['students']->pluck('student_id')->all())->get()->keyBy('id');

        $release = ExamResultRelease::activeForSection($school, $exam, $selection);
        $releaseBanner = $release ? 'Released on '.$release->released_at->format('j F Y').', version '.$release->version : null;

        return response()->view('admin.exam-report-card', [
            'branch' => $branch, 'exam' => $record, 'students' => $results['students'], 'scale' => $results['scale'],
            'session' => $branch->schoolSessions()->findOrFail($record->school_session_id)->title,
            'grade' => DB::table('grades')->where('school_id', $school)->where('id', $selection['grade_id'])->value('title'),
            'section' => DB::table('sections')->where('school_id', $school)->where('id', $selection['section_id'])->value('title'),
            'pupils' => $pupils, 'printedOn' => today()->format('j F Y'), 'provisionalBanner' => $releaseBanner ?? self::PROVISIONAL_BANNER,
        ], 200, ['Cache-Control' => 'private, no-store']);
    }
}
