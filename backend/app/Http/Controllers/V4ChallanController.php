<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Models\StudentFeeCharge;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchModules;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class V4ChallanController extends Controller
{
    private const EXCLUDED_STATUSES = ['void', 'voided', 'cancelled', 'canceled'];

    public function __invoke(Request $request, int $school, int $student, string $month, BranchModules $modules, BranchFinanceAvailability $finance): Response
    {
        $user = $request->user();
        abort_unless($user->is_active, 403);
        $branch = ($user->isSuperAdmin() ? School::query() : $user->activeSchools())->findOrFail($school);
        abort_unless($user->schoolAccessRole($branch) !== 'student' && $user->hasSchoolPermission($branch, 'fees.view'), 403);
        $modules->assertEnabled($school, 'fees');

        $pupil = $branch->students()->with('guardian')->findOrFail($student);
        $charges = StudentFeeCharge::query()->where('school_id', $school)->where('student_id', $student)
            ->where('billing_month', $month)->whereNotIn('status', self::EXCLUDED_STATUSES)
            ->with('feeMaster.feeType')->orderBy('id')->get();
        abort_if($charges->isEmpty(), 404);

        $monthEnd = CarbonImmutable::parse($month.'-01')->endOfMonth()->toDateString();
        $enrollment = $pupil->enrollments()->where('school_id', $school)
            ->where('enrolled_on', '<=', $monthEnd)->where(fn ($query) => $query
            ->whereNull('ended_on')->orWhere('ended_on', '>=', $monthEnd))
            ->with(['grade', 'section'])->orderByDesc('enrolled_on')->orderByDesc('id')->first();

        $showPayments = $finance->allows($school);
        $paid = $showPayments ? DB::table('posted_family_receipt_allocations as allocation')
            ->leftJoin('family_receipt_reversals as reversal', fn ($join) => $join
                ->on('reversal.school_id', '=', 'allocation.school_id')
                ->on('reversal.receipt_id', '=', 'allocation.receipt_id'))
            ->where('allocation.school_id', $school)->whereIn('allocation.charge_id', $charges->modelKeys())
            ->whereNull('reversal.id')->selectRaw('allocation.charge_id, SUM(allocation.amount_minor) AS paid')
            ->groupBy('allocation.charge_id')->pluck('paid', 'charge_id') : collect();

        $code = trim((string) $branch->branch_code);
        $admission = trim((string) $pupil->admission_number);
        $reference = ($code !== '' && $admission !== '' ? "$code-$admission" : (string) $student).'-'.str_replace('-', '', $month);
        $settings = app()->environment('testing') ? config('billing.receipt_pilot') : config('finance_reporting.operational');
        $currency = (string) ($settings['branch_id'] ?? '') === (string) $school
            ? ($settings['currency'] ?: 'PKR') : 'PKR';
        $format = static fn (int $minor): string => $currency.' '.number_format($minor / 100, 2, '.', ',');
        $rows = $charges->map(function (StudentFeeCharge $charge) use ($paid): array {
            $net = $this->minor($charge->amount);
            $settled = (int) $paid->get($charge->id, 0);

            return [
                'type' => $charge->feeMaster->feeType->title,
                'due' => $charge->due_date?->toDateString(),
                'gross' => $this->minor($charge->gross_amount),
                'discount' => $this->minor($charge->discount_amount),
                'net' => $net,
                'paid' => $settled,
                'remaining' => $net - $settled,
            ];
        });

        return response()->view('admin.v4-challan', [
            'branch' => $branch, 'pupil' => $pupil, 'enrollment' => $enrollment,
            'guardian' => $pupil->guardian?->guardian_name ?: ($pupil->guardian?->father_name ?: $pupil->guardian?->mother_name),
            'reference' => $reference, 'month' => $month, 'printDate' => today()->toDateString(),
            'rows' => $rows, 'showPayments' => $showPayments, 'format' => $format,
        ])->header('Cache-Control', 'no-store');
    }

    private function minor(string $amount): int
    {
        return (int) str_replace('.', '', $amount);
    }
}
