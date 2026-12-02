<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Staff;
use App\Models\StaffAttendanceRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffAttendanceController extends Controller
{
    private const DATE_RULES = ['required', 'date_format:Y-m-d', 'before_or_equal:today'];

    public function index(Request $request, int $school): JsonResponse
    {
        $date = $request->validate(['attendance_date' => self::DATE_RULES])['attendance_date'];

        return $this->register($school, $date);
    }

    public function update(Request $request, int $school): JsonResponse
    {
        $data = $request->validate([
            'attendance_date' => self::DATE_RULES,
            'records' => ['present', 'array', 'list'],
            'records.*.staff_id' => ['required', 'integer', 'distinct'],
            'records.*.status' => ['required', Rule::in(['present', 'absent', 'late', 'leave'])],
            'records.*.note' => ['nullable', 'string', 'max:200'],
        ]);
        $date = $data['attendance_date'];
        DB::transaction(function () use ($school, $date, $data, $request): void {
            School::query()->lockForUpdate()->findOrFail($school);
            $eligible = $this->eligibleStaff($school, $date)->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $submitted = array_map('intval', array_column($data['records'], 'staff_id'));
            sort($submitted, SORT_NUMERIC);
            if ($submitted !== $eligible) {
                throw ValidationException::withMessages(['records' => ['Submit one attendance status for every active staff member in this branch.']]);
            }

            $existing = StaffAttendanceRecord::query()->where('school_id', $school)->where('attendance_date', $date)->get()->keyBy('staff_id');
            foreach ($data['records'] as $row) {
                $record = $existing->get($row['staff_id']) ?? new StaffAttendanceRecord([
                    'school_id' => $school, 'staff_id' => $row['staff_id'], 'attendance_date' => $date,
                ]);
                $record->fill(['status' => $row['status'], 'note' => $row['note'] ?? null]);
                if ($record->isDirty()) {
                    $record->marked_by_user_id = $request->user()->id;
                    $record->save();
                }
            }
        }, 3);

        return $this->register($school, $date);
    }

    private function eligibleStaff(int $school, string $date): Builder
    {
        return Staff::query()->where('school_id', $school)->where('status', 'active')->whereDate('joining_date', '<=', $date);
    }

    private function register(int $school, string $date): JsonResponse
    {
        $records = StaffAttendanceRecord::query()->where('school_id', $school)->where('attendance_date', $date)->get()->keyBy('staff_id');
        $staff = $this->eligibleStaff($school, $date)->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->get(['id', 'staff_no', 'first_name', 'last_name']);

        return response()->json(['data' => $staff->map(function (Staff $person) use ($records): array {
            $record = $records->get($person->id);

            return [
                'staff_id' => $person->id, 'staff_no' => $person->staff_no,
                'first_name' => $person->first_name, 'last_name' => $person->last_name,
                'status' => $record?->status, 'note' => $record?->note === null ? null : e($record->note),
                'marked_by_user_id' => $record?->marked_by_user_id, 'updated_at' => $record?->updated_at?->toISOString(),
            ];
        })]);
    }
}
