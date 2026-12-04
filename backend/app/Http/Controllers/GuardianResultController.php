<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamResultRelease;
use App\Models\School;
use App\Services\ExamResultsPreview;
use App\Services\GuardianResultAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class GuardianResultController
{
    public function __invoke(Request $request, GuardianResultAccess $access, ExamResultsPreview $preview): Response
    {
        $account = $request->user();
        abort_unless($account->is_active, 403);

        $selection = $request->validate([
            'print' => ['required_with:student_id', 'integer', 'min:1'],
            'student_id' => ['required_with:print', 'integer', 'min:1'],
        ]);
        $print = isset($selection['print']);
        $branchIds = DB::table('verified_guardian_account_links')->where('user_id', $account->id)
            ->whereNull('revoked_at')->distinct()->select('school_id');
        $branches = School::query()->whereIn('id', $branchIds)->where('status', 'active')->orderBy('name')->get();
        $results = $branches->flatMap(function (School $branch) use ($account, $access, $preview, $selection, $print) {
            $students = $access->studentIds($account, $branch->id);
            if ($print) {
                $students = $students->intersect([(int) $selection['student_id']]);
            }

            return $this->results($branch, $students, $preview, $selection['print'] ?? null);
        });
        abort_if($print && $results->isEmpty(), 404);

        Inertia::setRootView('admin.app');

        return Inertia::render('Admin/GuardianResults', [
            'results' => $results, 'print' => $print, 'accountUrl' => route('directory.dashboard', absolute: false),
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    private function results(School $branch, Collection $students, ExamResultsPreview $preview, ?int $releaseId): Collection
    {
        if ($students->isEmpty()) {
            return collect();
        }

        $today = today()->toDateString();
        $enrollments = Enrollment::query()->where('school_id', $branch->id)->whereIn('student_id', $students)
            ->where('enrolled_on', '<=', $today)
            ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', $today))
            ->get()->groupBy(fn ($row) => "$row->grade_id:$row->section_id:$row->academic_year");
        if ($enrollments->isEmpty()) {
            return collect();
        }

        $releases = ExamResultRelease::query()->where('school_id', $branch->id)->whereNull('withdrawn_at')
            ->when($releaseId !== null, fn ($query) => $query->whereKey($releaseId))
            ->where(function ($query) use ($students) {
                foreach ($students as $student) {
                    $query->orWhereJsonContains('student_ids', $student);
                }
            })->orderByDesc('released_at')->orderByDesc('id')->get();
        $exams = Exam::query()->where('school_id', $branch->id)->whereKey($releases->pluck('exam_id')->all())->get()->keyBy('id');
        $sessions = $branch->schoolSessions()->whereKey($exams->pluck('school_session_id')->all())->get()->keyBy('id');

        return $releases->flatMap(function (ExamResultRelease $release) use ($exams, $sessions, $enrollments, $preview, $branch) {
            $exam = $exams->get($release->exam_id);
            $session = $sessions->get($exam?->school_session_id);
            if (! $session) {
                return [];
            }

            $year = $session->starts_on->format('Y').'-'.$session->ends_on->format('Y');
            $eligible = $enrollments->get("$release->grade_id:$release->section_id:$year", collect())->pluck('student_id')->unique();

            return $eligible->intersect($release->student_ids)->map(function (int $student) use ($release, $exam, $session, $preview, $branch) {
                $data = $preview->build($exam, $release->only(['grade_id', 'section_id']), $student)['students']->first();

                return $release->only(['id', 'version', 'released_at']) + [
                    'exam' => $exam->name, 'session' => $session->title, 'branch' => $branch->name,
                    'student' => Arr::only($data, ['name', 'admission_number', 'subjects', 'overall']),
                    'studentId' => $student,
                ];
            })->values();
        });
    }
}
