<?php

namespace App\Console\Commands;

use App\Services\BillingObligationMappingPreview;
use App\Services\BillingReconciliationPreview;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchModules;
use App\Services\LegacyBillingFreeze;
use App\Services\V4OverdueBalances;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use OverflowException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class FinanceCutoverCheck extends Command
{
    protected $signature = 'finance:cutover-check {branch : School branch ID} {--cutover= : Planned YYYY-MM-DD cutover}
        {--mapping-evidence= : Local JSON evidence for the optional mapping section}
        {--list : List up to 50 unpaid unjournaled charge IDs}';

    protected $description = 'Check branch finance cutover readiness without changing data';

    public function handle(
        BillingReconciliationPreview $preview,
        BillingObligationMappingPreview $mapping,
        BranchFinanceAvailability $availability,
        BranchModules $modules,
        LegacyBillingFreeze $freeze,
        V4OverdueBalances $balances,
    ): int {
        $branch = filter_var($this->argument('branch'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $date = $this->option('cutover');
        if ($branch === false || ! is_string($date) || ! preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D', $date, $parts)
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            $this->error('Provide a positive branch ID and a valid cutover date in YYYY-MM-DD format.');
            $this->line('NOT READY (blockers: 1)');

            return self::FAILURE;
        }

        $this->line("php artisan finance:cutover-check {$branch} --cutover={$date}"
            .($this->option('mapping-evidence') !== null ? ' --mapping-evidence=[supplied]' : '')
            .($this->option('list') ? ' --list' : ''));
        $this->line("Cutover: {$date} | Environment: ".app()->environment());
        $status = DB::table('schools')->where('id', $branch)->whereNull('deleted_at')->value('status');
        if ($status !== 'active') {
            return $this->report([1 => ['Branch', 'BLOCKER', $status === null ? 'Branch not found' : 'Branch is inactive']]);
        }

        $scope = ['school_id' => $branch];
        $catalogue = $modules->forBranch($branch)->keyBy('slug');
        $finance = $catalogue->get('finance')['enabled'] ?? false;
        $posting = $catalogue->get('finance_posting')['enabled'] ?? false;
        $read = $availability->allows($branch);
        $write = $availability->allows($branch, writing: true);
        $on = fn (bool $enabled): string => $enabled ? 'on' : 'off';
        $settings = config('finance_reporting.operational', []);
        $timezone = DB::table('branch_accounting_settings')->where($scope)->value('timezone');
        $period = DB::table('branch_accounting_periods')->where($scope)->where('open_marker', 'open')
            ->where('starts_on', '<=', $date)->where('ends_on', '>=', $date)->value('id');
        $journal = DB::table('branch_journal_entries')->where($scope);
        $first = (clone $journal)->min('posted_on');
        $opening = (clone $journal)->where('source_key', 'opening-balances')->value('posted_on');
        $enabledAt = DB::table('branch_audit_entries')->where($scope)->where('action', 'module.enabled')
            ->where('target_id', 'finance_posting')->min('recorded_at')
            ?? DB::table('school_modules')->where($scope)->where('is_enabled', true)
                ->whereIn('module_id', DB::table('modules')->where('slug', 'finance_posting')->select('id'))->value('enabled_at');
        $enabledDate = $enabledAt ? CarbonImmutable::parse($enabledAt, 'UTC')->setTimezone($timezone ?: 'Asia/Karachi')->toDateString() : null;

        $checks = [
            1 => ['Branch', 'PASS', "Branch {$branch} is active"],
            2 => ['Finance modules', $finance && $posting && $read && $write ? 'PASS' : 'WARN',
                'Finance '.$on($finance).', posting '.$on($posting).', server enabled '.$on((bool) ($settings['enabled'] ?? false))
                .', server writes '.$on((bool) ($settings['writes_enabled'] ?? false)).', read '.$on($read).', write '.$on($write)
                .($posting ? '' : '. Finance posting is not yet enabled')],
            3 => ['Accounting timezone', $timezone === null ? 'BLOCKER' : ($timezone === 'Asia/Karachi' ? 'PASS' : 'WARN'),
                $timezone === null ? 'Timezone is unset' : ($timezone === 'Asia/Karachi' ? $timezone : "{$timezone} differs from Asia/Karachi")],
            4 => ['Accounting period', $period === null ? 'BLOCKER' : 'PASS',
                $period === null ? 'No open period covers cutover' : "Open period {$period} covers cutover"],
            5 => ['Opening balance', $first !== null && $first < $date ? 'WARN' : 'PASS',
                ($opening ? "Opening balance dated {$opening}" : 'No opening balance').'. '
                .($first ? ($first < $date ? "First posting predates cutover: {$first}" : "First posting: {$first}") : 'No journal postings')
                .'. Open balances on or before the first posting date'],
        ];

        $journaled = (clone $journal)->where('posted_on', '<=', $date)->where('source_key', 'like', 'fee-charge:%')
            ->pluck('source_key')->flip();
        $charges = DB::table('student_fee_charges as charge')->where('charge.school_id', $branch)
            ->whereNotIn('charge.status', ['void', 'voided', 'cancelled', 'canceled'])
            ->where(fn ($query) => $query->whereNull('charge.created_at')->orWhereDate('charge.created_at', '<=', $date))
            ->when($enabledAt, fn ($query) => $query->where(fn ($time) => $time->whereNull('charge.created_at')->orWhere('charge.created_at', '<', $enabledAt)))
            ->leftJoinSub($balances->effectiveAllocations($branch, $date), 'effective', 'effective.charge_id', '=', 'charge.id')
            ->select('charge.id', 'charge.amount', 'effective.paid')->lazyById(500, 'charge.id', 'id');
        $count = $total = 0;
        $ids = [];
        foreach ($charges as $charge) {
            if ($journaled->has("fee-charge:{$charge->id}")) {
                continue;
            }
            $remaining = (int) str_replace('.', '', number_format((float) $charge->amount, 2, '.', '')) - (int) $charge->paid;
            if ($remaining > 0) {
                $count++;
                $total += $remaining;
                if ($this->option('list') && count($ids) < 50) {
                    $ids[] = $charge->id;
                }
            }
        }
        $checks[6] = ['Unjournaled v4 charges', $count ? 'BLOCKER' : 'PASS', "{$count} unpaid charges, {$total} minor units"
            .($count ? '. Verify opening balance coverage or resolve before posting' : '')
            .($ids ? '. Charge IDs: '.implode(', ', $ids) : '')];

        $previousDay = CarbonImmutable::parse($date, 'UTC')->subDay()->toDateString();
        try {
            $legacy = $preview->forBranch($branch, $previousDay)['legacy_invoices'];
            $checks[7] = ['Legacy billing', $legacy['unpaid_count'] ? 'WARN' : 'PASS',
                "{$legacy['unpaid_count']} unpaid legacy invoices, {$legacy['collectible_minor']} minor units as of {$previousDay}"
                .($legacy['unpaid_count'] ? '. Decide carry-forward or archive' : '')];
        } catch (OverflowException $exception) {
            $checks[7] = ['Legacy billing', 'BLOCKER', $exception->getMessage()];
        }
        $checks[8] = $this->mappingCheck($mapping, $branch, $previousDay);

        $receipts = DB::table('posted_family_receipts')->where($scope)->whereNotNull('period_id')->where('currency', 'PKR');
        $reversals = DB::table('family_receipt_reversals')->where($scope)->whereNotNull('period_id')->where('currency', 'PKR');
        $early = (clone $receipts)->where('accounting_date', '<', $date)->count();
        $receiptCount = $receipts->when($enabledDate, fn ($query) => $query->where('accounting_date', '>=', $enabledDate))->count();
        $reversalCount = $reversals->when($enabledDate, fn ($query) => $query->where('accounting_date', '>=', $enabledDate))->count();
        $checks[9] = ['Existing v4 activity', $early || (! $enabledDate && ($receiptCount || $reversalCount)) ? 'WARN' : 'PASS',
            "{$receiptCount} receipts, {$reversalCount} reversals".($enabledDate ? " since {$enabledDate}" : ' (enabled date unavailable, all dates)')
            .($early ? ". {$early} before cutover, likely test receipts" : '')];
        try {
            $freeze->assertWritable($branch);
            $frozen = 'writable';
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }
            $frozen = 'frozen';
        }
        $checks[10] = ['Legacy freeze', 'WARN', "Legacy writes are {$frozen}. Enabling posting freezes legacy writes for this branch"];

        return $this->report($checks);
    }

    private function mappingCheck(BillingObligationMappingPreview $mapping, int $branch, string $date): array
    {
        $path = $this->option('mapping-evidence');
        if ($path === null) {
            return ['Legacy overlap', 'WARN', 'UNVERIFIED: no mapping evidence supplied'];
        }

        try {
            $count = $mapping->fromFile($path, $branch, $date)['charges']['confirmed']['count'];

            return ['Legacy overlap', $count ? 'WARN' : 'PASS',
                "{$count} confirmed overlaps as of {$date}".($count ? '. Decide one owner per obligation' : '')];
        } catch (InvalidArgumentException|OverflowException $exception) {
            return ['Legacy overlap', 'BLOCKER', $exception->getMessage()];
        }
    }

    private function report(array $checks): int
    {
        $rows = [];
        $blockers = [];
        foreach ($checks as $number => [$check, $status, $reason]) {
            $rows[] = [$number, $check, $status, $reason];
            if ($status === 'BLOCKER') {
                $blockers[] = $number;
            }
        }
        $this->table(['#', 'Check', 'Status', 'Reason'], $rows);
        $this->line($blockers ? 'NOT READY (blockers: '.implode(', ', $blockers).')' : 'READY');

        return $blockers ? self::FAILURE : self::SUCCESS;
    }
}
