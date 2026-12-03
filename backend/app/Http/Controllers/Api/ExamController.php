<?php

namespace App\Http\Controllers\Api;

use App\Models\Exam;
use App\Models\ExamResultRelease;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamController
{
    public function index(Request $request, int $school): JsonResponse
    {
        return response()->json(['data' => $this->exams($school)->with('subjects')
            ->when(! $request->boolean('include_archived'), fn (Builder $query) => $query->whereNull('archived_at'))
            ->orderByDesc('id')->get()]);
    }

    public function show(int $school, int $exam): JsonResponse
    {
        return response()->json(['data' => $this->exams($school)->with('subjects')->findOrFail($exam)]);
    }

    public function store(Request $request, int $school): JsonResponse
    {
        return $this->save($request, $school, null);
    }

    public function update(Request $request, int $school, int $exam): JsonResponse
    {
        return $this->save($request, $school, $exam);
    }

    public function archive(int $school, int $exam): Response
    {
        $record = $this->exams($school)->findOrFail($exam);
        if ($record->archived_at === null) {
            $record->update(['archived_at' => now()]);
        }

        return response()->noContent();
    }

    public function unarchive(int $school, int $exam): Response
    {
        $this->exams($school)->findOrFail($exam)->update(['archived_at' => null]);

        return response()->noContent();
    }

    public function destroy(int $school, int $exam): Response
    {
        DB::transaction(function () use ($school, $exam): void {
            $record = $this->exams($school)->lockForUpdate()->findOrFail($exam);
            abort_if($record->subjects()->whereHas('marks')->exists(), 409, 'This exam has marks. Archive the exam instead.');
            abort_if(ExamResultRelease::forExam($school, $exam)->exists(), 409, 'This exam has release history. Archive the exam instead.');
            $record->delete();
        }, 3);

        return response()->noContent();
    }

    private function save(Request $request, int $school, ?int $exam): JsonResponse
    {
        try {
            $record = DB::transaction(function () use ($request, $school, $exam): Exam {
                $record = $exam === null
                    ? new Exam(['school_id' => $school, 'created_by_user_id' => $request->user()->id])
                    : $this->exams($school)->lockForUpdate()->findOrFail($exam);
                $uniqueName = Rule::unique('exams', 'name')->where('school_id', $school)
                    ->where('school_session_id', $request->integer('school_session_id'));
                if ($exam !== null) {
                    $uniqueName->ignore($record->id);
                }
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:120', $uniqueName],
                    'school_session_id' => ['required', 'integer', Rule::exists('school_sessions', 'id')->where('school_id', $school)],
                    'starts_on' => ['nullable', 'date_format:Y-m-d'],
                    'ends_on' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('starts_on'), 'after_or_equal:starts_on')],
                    'subjects' => ['required', 'array', 'list', 'min:1'],
                    'subjects.*' => ['required', 'array:grade_id,subject_id,max_marks'],
                    'subjects.*.grade_id' => ['required', 'integer', 'min:1'],
                    'subjects.*.subject_id' => ['required', 'integer', 'min:1'],
                    'subjects.*.max_marks' => ['required', 'integer', 'between:1,1000'],
                ]);
                $subjects = $data['subjects'];
                unset($data['subjects']);
                $links = DB::table('grade_subject')->where('school_id', $school)
                    ->whereIn('grade_id', array_unique(array_column($subjects, 'grade_id')))
                    ->whereIn('subject_id', array_unique(array_column($subjects, 'subject_id')))
                    ->lockForUpdate()->get(['grade_id', 'subject_id'])
                    ->keyBy(fn ($link) => "$link->grade_id:$link->subject_id");
                foreach ($subjects as $index => $subject) {
                    $key = (int) $subject['grade_id'].':'.(int) $subject['subject_id'];
                    if ($links->pull($key) === null) {
                        throw ValidationException::withMessages([
                            "subjects.$index.subject_id" => ['Select a different subject already linked to this grade in the branch.'],
                        ]);
                    }
                }

                $releasedGrades = ExamResultRelease::forExam($school, $record->id ?? 0)->whereNull('withdrawn_at')->pluck('grade_id')->flip();
                abort_if($releasedGrades->isNotEmpty() && $record->school_session_id !== (int) $data['school_session_id'],
                    409, ExamResultRelease::LOCKED_MESSAGE);
                $record->fill($data + ['starts_on' => null, 'ends_on' => null])->save();
                $existing = $record->subjects()->lockForUpdate()->get()->keyBy(fn ($row) => "$row->grade_id:$row->subject_id");
                foreach ($subjects as $index => $subject) {
                    $key = (int) $subject['grade_id'].':'.(int) $subject['subject_id'];
                    $current = $existing->pull($key);
                    if (! $current) {
                        abort_if($releasedGrades->has($subject['grade_id']), 409, ExamResultRelease::LOCKED_MESSAGE);
                        $record->subjects()->create($subject + ['school_id' => $school]);
                        continue;
                    }
                    if ((int) $subject['max_marks'] !== $current->max_marks) {
                        abort_if($releasedGrades->has($current->grade_id), 409, ExamResultRelease::LOCKED_MESSAGE);
                        $maximum = $current->marks()->max('marks');
                        if ($maximum !== null && $subject['max_marks'] < $maximum) {
                            throw ValidationException::withMessages(["subjects.$index.max_marks" => 'Maximum marks cannot be below an existing score.']);
                        }
                        $current->update(['max_marks' => $subject['max_marks']]);
                    }
                }
                foreach ($existing as $removed) {
                    abort_if($releasedGrades->has($removed->grade_id), 409, ExamResultRelease::LOCKED_MESSAGE);
                    abort_if($removed->marks()->exists(), 409, 'This subject has marks. Clear the marks or archive the exam.');
                    $removed->delete();
                }

                return $record->refresh()->load('subjects');
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => ['An exam with this name already exists in the session.']]);
        }

        return response()->json(['data' => $record], $exam === null ? 201 : 200);
    }

    private function exams(int $school): Builder
    {
        return Exam::query()->where('school_id', $school);
    }
}
