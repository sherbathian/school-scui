<?php

namespace App\Services;

use App\Models\StudentFeeCharge;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class V4OverdueBalances
{
    public function forBranch(int $school, string $date, array $filters): array
    {
        $paid = $this->effectiveAllocations($school, $date);
        $charges = StudentFeeCharge::query()->where('student_fee_charges.school_id', $school)
            ->where('billing_month', '<=', substr($date, 0, 7))
            ->whereNotIn('status', ['void', 'voided', 'cancelled', 'canceled'])
            ->where(fn ($query) => $query->where('due_date', '<', $date)->orWhereNull('due_date'))
            ->whereHas('student', fn ($query) => $query->where('school_id', $school))
            ->leftJoinSub($paid, 'effective', 'effective.charge_id', '=', 'student_fee_charges.id')
            ->select('student_fee_charges.*')->addSelect('effective.paid')
            ->with([
                'feeMaster.feeType',
                'student.guardian' => fn ($query) => $query->where('school_id', $school),
                'student.enrollments' => fn ($query) => $query->where('school_id', $school)
                    ->where('enrolled_on', '<=', $date)
                    ->where(fn ($query) => $query->whereNull('ended_on')->orWhere('ended_on', '>=', $date))
                    ->orderByDesc('enrolled_on')->orderByDesc('id')->with(['grade', 'section']),
            ])->lazyById(500, 'student_fee_charges.id', 'id');

        $rows = [];
        $missing = 0;
        foreach ($charges as $charge) {
            $remaining = (int) str_replace('.', '', $charge->amount) - (int) $charge->paid;
            $student = $charge->student;
            $enrollment = $student->enrollments->first();
            if ($remaining <= 0
                || (isset($filters['grade']) && (int) $filters['grade'] !== $enrollment?->grade_id)
                || (isset($filters['section']) && (int) $filters['section'] !== $enrollment?->section_id)) {
                continue;
            }
            if ($charge->due_date === null) {
                $missing++;
                continue;
            }

            $due = $charge->due_date->toDateString();
            $guardian = $student->guardian;
            $rows[$student->id] ??= [
                'student_id' => $student->id,
                'student_name' => $student->full_name ?: trim($student->first_name.' '.$student->last_name),
                'admission_number' => $student->admission_number,
                'class' => $enrollment?->grade?->title,
                'section' => $enrollment?->section?->title,
                'guardian_name' => $guardian?->guardian_name ?: ($guardian?->father_name ?: $guardian?->mother_name),
                'overdue_minor' => 0, 'oldest_due_date' => $due, 'charges' => [],
            ];
            $row = &$rows[$student->id];
            $row['overdue_minor'] += $remaining;
            $row['oldest_due_date'] = min($row['oldest_due_date'], $due);
            $row['charges'][] = [
                'fee_type' => $charge->feeMaster?->feeType?->title, 'billing_month' => $charge->billing_month,
                'due_date' => $due, 'remaining_minor' => $remaining,
            ];
            unset($row);
        }

        $asOf = CarbonImmutable::parse($date);
        $rows = collect($rows)->map(function (array $row) use ($asOf): array {
            $row['days_overdue'] = (int) CarbonImmutable::parse($row['oldest_due_date'])->diffInDays($asOf);

            return $row;
        })->filter(fn (array $row) => match ($filters['age'] ?? null) {
            '1-30' => $row['days_overdue'] <= 30,
            '31-60' => $row['days_overdue'] > 30 && $row['days_overdue'] <= 60,
            'over60' => $row['days_overdue'] > 60,
            default => true,
        })->sortBy(match ($filters['sort'] ?? null) {
            'oldest' => [['oldest_due_date', 'asc'], ['student_id', 'asc']],
            'name' => [['student_name', 'asc'], ['student_id', 'asc']],
            default => [['overdue_minor', 'desc'], ['student_id', 'asc']],
        })->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $pagination = new LengthAwarePaginator($rows->forPage($page, 50)->values(), $rows->count(), 50, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
            'query' => ['as_of' => $date] + $filters,
        ]);

        return $pagination->toArray() + [
            'currency' => 'PKR', 'as_of' => $date, 'missing_due_date_count' => $missing,
            'grades' => DB::table('grades')->where('school_id', $school)->orderBy('title')->get(['id', 'title']),
            'sections' => DB::table('sections')->where('school_id', $school)->orderBy('title')->get(['id', 'title']),
        ];
    }

    private function effectiveAllocations(int $school, string $date): Builder
    {
        $receipts = DB::table('posted_family_receipts')->where('school_id', $school)->where('currency', 'PKR')
            ->whereNotNull('period_id')->where('accounting_date', '<=', $date)
            ->whereNotExists(fn (Builder $query) => $query->selectRaw('1')->from('family_receipt_reversals as reversal')
                ->whereColumn('reversal.receipt_id', 'posted_family_receipts.id')
                ->whereColumn('reversal.school_id', 'posted_family_receipts.school_id')
                ->whereColumn('reversal.currency', 'posted_family_receipts.currency')
                ->whereNotNull('reversal.period_id')->where('reversal.accounting_date', '<=', $date))
            ->select('id');

        return DB::table('posted_family_receipt_allocations')->where('school_id', $school)
            ->whereIn('receipt_id', $receipts)->groupBy('charge_id')->selectRaw('charge_id, SUM(amount_minor) AS paid');
    }
}
