<?php

namespace App\Services;

use App\Models\FeeMaster;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ApplyStudentFeeDiscount
{
    public function rules(int $school, FeeMaster $master, array $studentIds, string $date): Collection
    {
        if (! $master->feeGroup->allows_discount || $studentIds === []) {
            return collect();
        }

        return DB::table('student_fee_discounts as assignment')
            ->join('fee_discounts as rule', fn ($join) => $join
                ->on('rule.id', '=', 'assignment.fee_discount_id')
                ->on('rule.school_id', '=', 'assignment.school_id'))
            ->where('assignment.school_id', $school)
            ->whereIn('assignment.student_id', $studentIds)
            ->where(fn ($query) => $query->whereNull('assignment.school_session_id')
                ->orWhere('assignment.school_session_id', $master->school_session_id))
            ->where(fn ($query) => $query->whereNull('assignment.starts_on')->orWhere('assignment.starts_on', '<=', $date))
            ->where(fn ($query) => $query->whereNull('assignment.ends_on')->orWhere('assignment.ends_on', '>=', $date))
            ->distinct()
            ->get(['assignment.student_id', 'rule.id', 'rule.discount_type', 'rule.value'])
            ->groupBy('student_id');
    }

    /** @return array{gross_amount: string, discount_amount: string, amount: string} */
    public function amounts(string $grossAmount, Collection $rules): array
    {
        $gross = BigDecimal::of($grossAmount)->toScale(2);
        $net = $gross;

        foreach ($rules->where('discount_type', 'fixed') as $rule) {
            $net = $net->minus((string) $rule->value);
        }
        if ($net->isNegative()) {
            $net = BigDecimal::zero();
        }

        foreach ($rules->where('discount_type', 'percentage') as $rule) {
            $net = $net->multipliedBy(BigDecimal::of(100)->minus((string) $rule->value))->withPointMovedLeft(2);
        }

        $net = $net->toScale(2, RoundingMode::HalfUp);

        return ['gross_amount' => (string) $gross, 'discount_amount' => (string) $gross->minus($net), 'amount' => (string) $net];
    }
}
