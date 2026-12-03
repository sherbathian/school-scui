<?php

namespace App\Http\Controllers\Api;

use App\Models\Exam;
use App\Models\ExamResultRelease;
use App\Services\BranchAuditLog;
use App\Services\ExamResultsPreview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamResultReleaseController
{
    public function __construct(private ExamResultsPreview $preview, private BranchAuditLog $audit) {}

    public function show(Request $request, int $school, int $exam): JsonResponse
    {
        $record = Exam::query()->where('school_id', $school)->findOrFail($exam);
        $selection = $this->selection($request);
        $students = $this->preview->build($record, $selection)['students'];
        $missing = $this->missing($students);
        $active = ExamResultRelease::activeForSection($school, $exam, $selection);
        $history = ExamResultRelease::forExam($school, $exam)->where($selection)
            ->with(['releasedBy:id,name', 'withdrawnBy:id,name'])->orderByDesc('version')->limit(5)->get();
        $user = $request->user();
        $branch = $user->activeSchools()->findOrFail($school);
        $adminRoles = ['admin', 'school_admin'];
        $canRelease = $user->schools()->whereKey($school)->wherePivot('is_active', true)->wherePivotIn('role', $adminRoles)->exists()
            && ($user->hasSchoolPermission($branch, 'exam_results.release') || $user->roles()->where('roles.team_id', $school)
                ->whereIn('roles.name', $adminRoles)->whereHas('permissions', fn ($query) => $query->where('name', 'exam_results.release'))->exists());

        return response()->json(['data' => [
            'state' => $active ? 'released' : ($record->archived_at === null && $students->isNotEmpty() && $missing === 0 ? 'ready' : 'not_ready'),
            'missing_entries' => $missing, 'can_release' => $canRelease,
            'active_release' => $active ? $this->summary($active) : null,
            'history' => $history->map(fn ($release) => $this->summary($release)),
        ]]);
    }

    public function store(Request $request, int $school, int $exam): JsonResponse
    {
        $selection = $this->selection($request);

        return DB::transaction(function () use ($request, $school, $exam, $selection) {
            $record = Exam::query()->where('school_id', $school)->lockForUpdate()->findOrFail($exam);
            abort_if($record->archived_at !== null, 409, 'Unarchive the exam before releasing results.');
            $active = ExamResultRelease::activeForSection($school, $exam, $selection);
            if ($active) {
                return response()->json(['data' => $this->summary($active)]);
            }
            $results = $this->preview->build($record, $selection, lockRoster: true);
            $students = $results['students'];
            $missing = $this->missing($students);
            if ($students->isEmpty() || $missing > 0) {
                return response()->json(['message' => $students->isEmpty() ? 'The section has no eligible students.'
                    : "$missing marks entries are missing.", 'missing_entries' => $missing], 409);
            }

            $release = ExamResultRelease::create($selection + [
                'school_id' => $school, 'exam_id' => $exam,
                'version' => (int) ExamResultRelease::forExam($school, $exam)->where($selection)->max('version') + 1,
                'released_at' => now(), 'released_by_user_id' => $request->user()->id,
                'results_hash' => hash('sha256', json_encode($results, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
                'student_ids' => $students->pluck('student_id')->all(), 'student_count' => $students->count(),
                'subject_count' => $students->first()['subjects']->count(), 'scale' => $results['scale'],
            ]);
            $this->audit->record($request->user(), $school, 'exam_results.released', $release->id, null, $this->auditData($release));

            return response()->json(['data' => $this->summary($release)], 201);
        }, 3);
    }

    public function withdraw(Request $request, int $school, int $exam): JsonResponse
    {
        $selection = $this->selection($request);
        $reason = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']])['reason'];

        return DB::transaction(function () use ($request, $school, $exam, $selection, $reason) {
            $record = Exam::query()->where('school_id', $school)->lockForUpdate()->findOrFail($exam);
            abort_if($record->archived_at !== null, 409, 'Unarchive the exam before withdrawing results.');
            $active = ExamResultRelease::activeForSection($school, $exam, $selection);
            if (! $active) {
                $this->preview->build($record, $selection);
                abort(409, 'There is no active release for this section.');
            }
            ExamResultRelease::withoutTimestamps(fn () => $active->update([
                'withdrawn_at' => now(), 'withdrawn_by_user_id' => $request->user()->id, 'withdraw_reason' => $reason,
            ]));
            $this->audit->record($request->user(), $school, 'exam_results.withdrawn', $active->id, null, $this->auditData($active) + ['reason' => $reason]);

            return response()->json(['data' => $this->summary($active)]);
        }, 3);
    }

    private function selection(Request $request): array
    {
        return $request->validate(['grade_id' => ['required', 'integer', 'min:1'], 'section_id' => ['required', 'integer', 'min:1']]);
    }

    private function missing(iterable $students): int
    {
        $missing = 0;
        foreach ($students as $student) {
            $missing += $student['subjects']->where('state', 'not_entered')->count();
        }

        return $missing;
    }

    private function summary(ExamResultRelease $release): array
    {
        return $release->only(['version', 'released_at', 'withdrawn_at', 'withdraw_reason']) + [
            'released_by' => $release->releasedBy?->name, 'withdrawn_by' => $release->withdrawnBy?->name,
        ];
    }

    private function auditData(ExamResultRelease $release): array
    {
        return $release->only(['exam_id', 'grade_id', 'section_id', 'version', 'student_count', 'subject_count', 'results_hash']);
    }
}
