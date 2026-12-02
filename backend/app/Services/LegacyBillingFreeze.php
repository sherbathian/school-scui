<?php

namespace App\Services;

class LegacyBillingFreeze
{
    public function __construct(private readonly BranchFinanceAvailability $finance) {}

    public function assertWritable(int $school): void
    {
        abort_if($this->finance->allows($school, writing: true), 409,
            'This branch uses v4 finance. Legacy billing writes are disabled.');
    }
}
