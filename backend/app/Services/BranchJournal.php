<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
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

    /** @param array<string, int> $lines Positive amounts are debits and negative amounts are credits. */
    public function post(int $branch, string $date, string $source, array $lines): int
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

        return DB::transaction(function () use ($branch, $date, $source, $lines, $hash): int {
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
