<?php

namespace App\Http\Controllers\Api;

use App\Models\School;
use App\Models\TimetablePeriod;
use App\Models\TimetableSetting;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TimetableSetupController
{
    public function __construct(private readonly TimetablePeriod $period) {}

    public function show(int $school): JsonResponse
    {
        $setting = TimetableSetting::where('school_id', $school)->first();
        $periods = $this->period->newQuery()->where('school_id', $school)->orderBy('position')->get()
            ->map(fn (TimetablePeriod $period) => $period->only(['id', 'position', 'name', 'is_break']) + [
                'starts_at' => substr($period->starts_at, 0, 5), 'ends_at' => substr($period->ends_at, 0, 5),
            ]);

        return response()->json(['data' => [
            'school_days' => $setting?->school_days ?? [1, 2, 3, 4, 5, 6],
            'uses_default_school_days' => $setting === null, 'periods' => $periods,
        ]]);
    }

    public function update(Request $request, int $school): JsonResponse
    {
        $data = $request->validate([
            'school_days' => ['required', 'array', 'list', 'min:1', 'max:7'],
            'school_days.*' => ['required', 'integer', 'between:1,7', 'distinct'],
            'periods' => ['required', 'array', 'list', 'min:1', 'max:12'],
            'periods.*' => ['required', 'array'],
            'periods.*.id' => ['sometimes', 'required', 'integer', 'min:1', 'distinct'],
            'periods.*.name' => ['required', 'string', 'max:40', 'distinct:ignore_case'],
            'periods.*.starts_at' => ['required', 'date_format:H:i'],
            'periods.*.ends_at' => ['required', 'date_format:H:i'],
            'periods.*.is_break' => ['required', 'boolean'],
        ]);
        $periods = $data['periods'];
        if (collect($periods)->every(fn ($period) => (bool) $period['is_break'])) {
            throw ValidationException::withMessages(['periods' => 'Include at least one teaching period.']);
        }
        foreach ($periods as $i => $period) {
            if ($period['starts_at'] >= $period['ends_at']) {
                throw ValidationException::withMessages(["periods.$i.ends_at" => 'End time must be after start time.']);
            }
            if ($i > 0 && $period['starts_at'] < $periods[$i - 1]['ends_at']) {
                throw ValidationException::withMessages(["periods.$i.starts_at" => 'Submit periods in chronological order without overlaps.']);
            }
        }

        return DB::transaction(function () use ($school, $data, $periods): JsonResponse {
            School::query()->lockForUpdate()->findOrFail($school);
            $setting = TimetableSetting::where('school_id', $school)->lockForUpdate()->first()
                ?? new TimetableSetting(['school_id' => $school]);
            $existing = $this->period->newQuery()->where('school_id', $school)->lockForUpdate()->get()->keyBy('id');
            $kept = collect($periods)->pluck('id')->filter();
            foreach ($periods as $i => $period) {
                if (isset($period['id']) && ! $existing->has($period['id'])) {
                    throw ValidationException::withMessages(["periods.$i.id" => 'Choose a period from this branch.']);
                }
            }
            $removed = $existing->except($kept->all());
            abort_if($removed->contains(fn (TimetablePeriod $period) => $period->inUse()), 409,
                'A period used by the timetable cannot be removed.');
            $removed->each->delete();

            $changes = [];
            foreach ($periods as $i => $period) {
                $row = isset($period['id']) ? $existing->get($period['id']) : new TimetablePeriod(['school_id' => $school]);
                $row->fill([
                    'position' => $i + 1, 'name' => $period['name'], 'is_break' => (bool) $period['is_break'],
                    'starts_at' => $period['starts_at'].':00', 'ends_at' => $period['ends_at'].':00',
                ]);
                if ($row->isDirty()) {
                    $changes[$i] = $row;
                }
                // Vacate occupied unique values so reordering and renaming can swap them.
                $temporary = [];
                if ($row->exists && $row->isDirty('position')) {
                    $temporary['position'] = $row->getOriginal('position') + 12;
                }
                if ($row->exists && $row->isDirty('name')) {
                    $temporary['name'] = (string) Str::uuid();
                }
                if ($temporary !== []) {
                    DB::table('timetable_periods')->where('id', $row->id)->update($temporary);
                }
            }
            foreach ($changes as $i => $row) {
                try {
                    $row->save();
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages(["periods.$i.name" => 'Period names must be unique in this branch.']);
                }
            }
            $setting->school_days = array_map('intval', $data['school_days']);
            if ($setting->isDirty()) {
                $setting->save();
            }

            return $this->show($school);
        }, 3);
    }
}
