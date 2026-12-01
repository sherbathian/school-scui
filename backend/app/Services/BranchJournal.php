<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BranchJournal
{
    public const ACCOUNTS = [
        'cash' => 'Cash',
        'bank' => 'Bank',
        'student_receivables' => 'Student receivables',
        'supplier_payables' => 'Supplier payables',
        'opening_equity' => 'Opening equity',
        'fee_income' => 'Fee income',
        'utilities_expense' => 'Utilities expense',
        'rent_expense' => 'Rent expense',
        'other_expense' => 'Other expense',
    ];

    public function __construct(private readonly BranchAccountingPeriods $calendar) {}

    /** @param array<string, int> $balances */
    public function openBalances(int $branch, int $actor, string $date, array $balances): int
    {
        $lines = array_filter($balances + ['opening_equity' => -array_sum($balances)]);
        if (count($lines) < 2) {
            throw ValidationException::withMessages(['balances' => 'Provide at least one nonzero opening balance.']);
        }

        return DB::transaction(function () use ($branch, $actor, $date, $lines): int {
            $this->calendar->lockBranch($branch);
            $entries = DB::table('branch_journal_entries')->where('school_id', $branch);
            if (! (clone $entries)->where('source_key', 'opening-balances')->exists()) {
                if ((clone $entries)->where('posted_on', '<', $date)->exists()) {
                    throw ValidationException::withMessages(['posted_on' => 'Use an opening date on or before the first journal posting.']);
                }
                $period = $this->calendar->current($branch);
                if ($date < $period['starts_on'] || $date > $period['accounting_date']) {
                    throw ValidationException::withMessages(['posted_on' => 'Use a date within the open period through today.']);
                }
            }

            return $this->write($branch, $date, 'opening-balances', $lines, $actor);
        }, 3);
    }

    public function reverse(int $branch, int $original, string $date, ?int $actor = null): int
    {
        return DB::transaction(function () use ($branch, $original, $date, $actor): int {
            $this->calendar->lockBranch($branch);
            $entry = DB::table('branch_journal_entries')->where('school_id', $branch)->where('id', $original)->first();
            if ($entry === null || str_starts_with($entry->source_key, 'reversal:') || $date < $entry->posted_on) {
                throw new InvalidArgumentException('Use an original journal entry from this branch and a date on or after its posting date.');
            }

            $lines = DB::table('branch_journal_lines')->where('entry_id', $original)->pluck('amount_minor', 'account')
                ->map(fn ($amount): int => -(int) $amount)->all();

            return $this->write($branch, $date, "reversal:{$original}", $lines, $actor);
        }, 3);
    }

    /** @param array<string, int> $lines Positive amounts are debits and negative amounts are credits. */
    public function post(int $branch, string $date, string $source, array $lines, ?int $actor = null): int
    {
        if (str_starts_with($source, 'reversal:') || $source === 'opening-balances') {
            throw new InvalidArgumentException('This journal source key is reserved.');
        }

        return $this->write($branch, $date, $source, $lines, $actor);
    }

    /** @param array<string, int> $lines */
    private function write(int $branch, string $date, string $source, array $lines, ?int $actor = null): int
    {
        if (! preg_match('/\A[a-z0-9:_-]{1,120}\z/', $source) || ! preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date)) {
            throw new InvalidArgumentException('Provide a valid source key and posting date.');
        }

        if (count($lines) < 2 || array_diff_key($lines, self::ACCOUNTS)) {
            throw new InvalidArgumentException('Use at least two chart of accounts codes.');
        }

        foreach ($lines as $amount) {
            if (! is_int($amount) || $amount === 0 || abs($amount) > intdiv(PHP_INT_MAX, count($lines))) {
                throw new InvalidArgumentException('Each line requires a nonzero integer amount in minor units.');
            }
        }

        if (array_sum($lines) !== 0) {
            throw new InvalidArgumentException('Journal debits and credits must balance.');
        }

        ksort($lines);
        $hash = hash('sha256', json_encode([$date, $lines], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($branch, $date, $source, $lines, $hash, $actor): int {
            $this->calendar->lockBranch($branch);
            $entry = DB::table('branch_journal_entries')->where('school_id', $branch)->where('source_key', $source)->lockForUpdate()->first();
            if ($entry !== null) {
                if ($entry->payload_hash !== $hash) {
                    throw new InvalidArgumentException('This source already belongs to a different journal entry.');
                }

                return (int) $entry->id;
            }

            $period = $this->calendar->current($branch);
            if ($date < $period['starts_on'] || $date > $period['accounting_date'] || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4))) {
                throw new InvalidArgumentException('The posting date must be within the open period through the current business date.');
            }

            $id = DB::table('branch_journal_entries')->insertGetId([
                'school_id' => $branch,
                'actor_id' => $actor,
                'period_id' => $period['period_id'],
                'posted_on' => $date,
                'source_key' => $source,
                'payload_hash' => $hash,
                'recorded_at_utc' => $period['recorded_at_utc'],
            ]);

            foreach ($lines as $account => $amount) {
                DB::table('branch_journal_lines')->insert(['entry_id' => $id, 'account' => $account, 'amount_minor' => $amount]);
            }

            return $id;
        }, 3);
    }
}
