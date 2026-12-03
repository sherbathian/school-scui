<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamResultRelease;
use App\Services\BranchModules;
use App\Services\ExamResultsPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class StudentResultController
{
    public function __invoke(Request $request, int $school, BranchModules $modules, ExamResultsPreview $preview): Response
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);
        $branch = $user->activeSchools()->findOrFail($school);
        abort_unless($user->schoolAccessRole($branch) === 'student', 403);
        $modules->assertEnabled($school, 'exams');
        $student = $branch->students()->where('status', 'active')->whereIn('id', DB::table('school_user')
            ->where('school_id', $school)->where('user_id', $user->id)->where('role', 'student')
            ->where('is_active', true)->select('student_id'))->firstOrFail();

        abort_if($request->query->has('student_id'), 422);
        $print = $request->validate(['print' => ['sometimes', 'required', 'integer', 'min:1']])['print'] ?? null;
        $today = today()->toDateString();
        $enrollments = Enrollment::query()->where('school_id', $school)->where('student_id', $student->id)
            ->where('enrolled_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today))
            ->get()->keyBy(fn ($row) => "$row->grade_id:$row->section_id:$row->academic_year");

        $releases = ExamResultRelease::query()->where('school_id', $school)->whereNull('withdrawn_at')
            ->whereJsonContains('student_ids', $student->id)->when($print !== null, fn ($query) => $query->whereKey($print))
            ->orderByDesc('released_at')->orderByDesc('id')->get();
        $exams = Exam::query()->where('school_id', $school)->whereKey($releases->pluck('exam_id')->all())->get()->keyBy('id');
        $sessions = $branch->schoolSessions()->whereKey($exams->pluck('school_session_id')->all())->get()->keyBy('id');

        $results = $releases->map(function (ExamResultRelease $release) use ($exams, $sessions, $enrollments, $student, $preview) {
            $exam = $exams->get($release->exam_id);
            $session = $sessions->get($exam->school_session_id);
            $year = $session->starts_on->format('Y').'-'.$session->ends_on->format('Y');
            if (! $enrollments->has("$release->grade_id:$release->section_id:$year")) {
                return null;
            }
            $data = $preview->build($exam, $release->only(['grade_id', 'section_id']), $student->id)['students']->first();

            return $release->only(['id', 'version', 'released_at']) + [
                'exam' => $exam->name, 'session' => $session->title,
                'student' => Arr::only($data, ['name', 'admission_number', 'subjects', 'overall']),
            ];
        })->filter()->values();
        abort_if($print !== null && $results->isEmpty(), 404);

        Inertia::setRootView('admin.app');

        return Inertia::render('Admin/Dashboard', ['studentResults' => [
            'branch' => $branch->only(['id', 'name']), 'results' => $results, 'print' => $print !== null,
        ]])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }
}
