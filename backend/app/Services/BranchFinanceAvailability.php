<?php

namespace App\Services;

class BranchFinanceAvailability
{
    public function __construct(private readonly BranchModules $modules) {}

    public function allows(int $school, bool $writing = false): bool
    {
        $pilot = config('billing.receipt_pilot');
        if (app()->environment('testing') && ($pilot['branch_id'] ?? null) === $school
            && ($pilot['currency'] ?? null) === 'PKR') {
            return true;
        }

        $settings = config('finance_reporting.operational');
        if (! app()->environment('production') || $school <= 0
            || ($settings['enabled'] ?? false) !== true
            || ($settings['currency'] ?? null) !== 'PKR'
            || ($writing && ($settings['writes_enabled'] ?? false) !== true)) {
            return false;
        }

        if (in_array($settings['branch_id'] ?? null, [$school, (string) $school], true)) {
            return true;
        }

        $catalogue = $this->modules->forBranch($school)->keyBy('slug');
        $finance = $catalogue->get('finance');
        $posting = $catalogue->get('finance_posting');

        return ($finance['enabled'] ?? false) && (! $writing
            || (($posting['enabled'] ?? false) && ! $finance['read_only'] && ! $posting['read_only']));
    }
}
