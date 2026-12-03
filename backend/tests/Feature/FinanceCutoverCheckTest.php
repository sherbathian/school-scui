<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\V4OverdueBalances;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FinanceCutoverCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_clean_branch_is_ready_without_evidence_and_the_check_writes_nothing(): void
    {
        $branch = $this->branch();
        $counts = fn () => collect(Schema::getTables())->mapWithKeys(fn ($table) => [
            $table['name'] => DB::table($table['name'])->count(),
        ])->all();
        $before = $counts();

        DB::enableQueryLog();
        try {
            $this->assertSame(0, $this->check($branch));
            foreach (DB::getQueryLog() as $query) {
                $this->assertStringStartsWith('select ', strtolower($query['query']));
            }
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $output = Artisan::output();
        $this->assertStringContainsString('UNVERIFIED: no mapping evidence supplied', $output);
        $this->assertStringContainsString('Finance posting is not yet enabled', $output);
        $this->assertStringContainsString("\nREADY\n", $output);
        $this->assertStringNotContainsString($branch->name, $output);
        $this->assertSame($before, $counts());
    }

    public function test_missing_timezone_and_uncovered_period_are_numbered_blockers(): void
    {
        $this->assertSame(1, $this->check(School::factory()->create()));
        $this->assertStringContainsString('NOT READY (blockers: 3, 4)', Artisan::output());
    }

    public function test_bad_cutover_and_unknown_or_inactive_branch_fail(): void
    {
        $branch = School::factory()->create(['status' => 'inactive']);
        foreach ([null, '2026-02-29', '2026-11-1'] as $date) {
            $options = $date === null ? [] : ['--cutover' => $date];
            $this->assertSame(1, Artisan::call('finance:cutover-check', ['branch' => $branch->id] + $options));
            $this->assertStringContainsString('valid cutover date', Artisan::output());
        }
        $this->assertSame(1, $this->check($branch));
        $this->assertStringContainsString('Branch is inactive', Artisan::output());
        $this->assertSame(1, $this->check((new School)->forceFill(['id' => 999999])));
        $this->assertStringContainsString('Branch not found', Artisan::output());
    }

    public function test_invalid_mapping_evidence_blocks_without_disclosing_content_or_hiding_other_checks(): void
    {
        $branch = $this->branch();
        $path = tempnam(sys_get_temp_dir(), 'cutover-');
        try {
            foreach (['Synthetic confidential marker', '[]', '{"invoice_links":["Synthetic confidential marker"]}'] as $content) {
                file_put_contents($path, $content);
                $this->assertSame(1, $this->check($branch, ['--mapping-evidence' => $path]));
                $output = Artisan::output();
                $this->assertStringContainsString('NOT READY (blockers: 8)', $output);
                $this->assertStringContainsString('Legacy freeze', $output);
                $this->assertStringNotContainsString($content, $output);
                $this->assertStringNotContainsString('Synthetic confidential marker', $output);
            }
        } finally {
            unlink($path);
        }
        $this->assertSame(1, $this->check($branch, ['--mapping-evidence' => $path]));
        $this->assertStringContainsString('Mapping evidence must be a readable local JSON file.', Artisan::output());
    }

    public function test_cutover_and_overdue_report_share_effective_allocations(): void
    {
        $branch = $this->branch();
        [$charge] = $this->charge($branch);
        $scope = ['school_id' => $branch->id];
        $period = DB::table('branch_accounting_periods')->where($scope)->value('id');
        $actor = User::factory()->create()->id;
        foreach ([['2026-11-20', 2500], ['2026-11-26', 1500]] as [$date, $amount]) {
            $entry = $scope + ['actor_id' => $actor, 'currency' => 'PKR', 'period_id' => $period, 'accounting_date' => $date, 'amount_minor' => $amount];
            $receipt = DB::table('posted_family_receipts')->insertGetId($entry + ['received_on' => $date, 'posted_at' => $date.' 12:00:00']);
            DB::table('posted_family_receipt_allocations')->insert($scope + ['receipt_id' => $receipt, 'charge_id' => $charge, 'amount_minor' => $amount]);
            if ($amount === 2500) {
                DB::table('family_receipt_reversals')->insert(['accounting_date' => '2026-11-27'] + $entry + [
                    'receipt_id' => $receipt, 'reason_code' => 'duplicate', 'reversed_on' => '2026-11-27', 'recorded_at' => '2026-11-27 12:00:00',
                ]);
            }
        }
        $overdue = app(V4OverdueBalances::class);
        foreach ([['2026-11-25', 2500], ['2026-11-27', 1500]] as [$date, $paid]) {
            $this->assertSame($paid, (int) $overdue->effectiveAllocations($branch->id, $date)->where('charge_id', $charge)->first()?->paid);
            $remaining = 10000 - $paid;
            $this->assertSame($remaining, $overdue->rowsForBranch($branch->id, $date, [])->sum('overdue_minor'));
            $this->assertSame(1, Artisan::call('finance:cutover-check', ['branch' => $branch->id, '--cutover' => $date]));
            $output = Artisan::output();
            $this->assertStringContainsString("1 unpaid charges, {$remaining} minor units", $output);
            $this->assertStringContainsString('NOT READY (blockers: 6)', $output);
            $this->assertStringContainsString('likely test receipts', $output);
        }
    }

    public function test_confirmed_mapping_and_legacy_balance_warn_without_exposing_evidence(): void
    {
        $branch = $this->branch();
        [$charge, $student, $type] = $this->charge($branch);
        $scope = ['school_id' => $branch->id];
        $legacy = DB::table('legacy_fee_types')->insertGetId($scope + ['title' => 'Synthetic', 'academic_year' => '2026-2027', 'amount_cents' => 10000]);
        $invoice = DB::table('fee_invoices')->insertGetId($scope + [
            'student_id' => $student, 'fee_type_id' => $legacy, 'academic_year' => '2026-2027',
            'description' => 'Synthetic private invoice', 'amount_cents' => 10000, 'created_at' => '2026-11-01',
        ]);
        DB::table('branch_accounting_settings')->where($scope)->update(['timezone' => 'UTC']);
        DB::table('branch_journal_entries')->insert($scope + [
            'period_id' => DB::table('branch_accounting_periods')->where($scope)->value('id'), 'posted_on' => '2026-11-01',
            'source_key' => "fee-charge:{$charge}", 'payload_hash' => str_repeat('0', 64), 'recorded_at_utc' => '2026-11-01 12:00:00',
        ]);
        $path = tempnam(sys_get_temp_dir(), 'cutover-');
        $evidence = json_encode(['invoice_links' => [[
            'invoice_id' => $invoice, 'charge_id' => $charge, 'billing_month' => '2026-11',
            'legacy_fee_type_id' => $legacy, 'v4_fee_type_id' => $type, 'invoice_currency' => 'PKR', 'charge_currency' => 'PKR',
        ]]], JSON_THROW_ON_ERROR);
        try {
            file_put_contents($path, $evidence);
            $this->assertSame(0, $this->check($branch, ['--mapping-evidence' => $path]));
            $output = Artisan::output();
            $this->assertStringContainsString('1 confirmed overlaps', $output);
            $this->assertStringContainsString('1 unpaid legacy invoices, 10000 minor units', $output);
            $this->assertStringContainsString('First posting predates cutover', $output);
            $this->assertStringContainsString('UTC differs from Asia/Karachi', $output);
            $this->assertStringNotContainsString($evidence, $output);
            $this->assertStringNotContainsString('Synthetic private invoice', $output);
        } finally {
            unlink($path);
        }
    }

    private function charge(School $branch): array
    {
        $scope = ['school_id' => $branch->id];
        $student = Student::factory()->create($scope)->id;
        $session = DB::table('school_sessions')->insertGetId($scope + ['title' => 'Synthetic', 'starts_on' => '2026-09-01', 'ends_on' => '2027-06-30']);
        $group = DB::table('fee_groups')->insertGetId($scope + ['title' => 'Synthetic']);
        $type = DB::table('fee_types')->insertGetId($scope + ['title' => 'Synthetic']);
        $values = $scope + ['school_session_id' => $session, 'billing_month' => '2026-11', 'due_date' => '2026-11-20', 'amount' => '100.00'];
        $master = DB::table('fee_masters')->insertGetId($values + ['fee_group_id' => $group, 'fee_type_id' => $type]);
        $charge = DB::table('student_fee_charges')->insertGetId($values + ['fee_master_id' => $master, 'student_id' => $student, 'created_at' => '2026-11-01']);

        return [$charge, $student, $type];
    }

    private function branch(): School
    {
        $branch = School::factory()->create(['name' => 'Synthetic private branch']);
        $scope = ['school_id' => $branch->id];
        DB::table('branch_accounting_settings')->insert($scope + ['timezone' => 'Asia/Karachi']);
        DB::table('branch_accounting_periods')->insert($scope + [
            'month' => '2026-11', 'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30', 'open_marker' => 'open',
        ]);

        return $branch;
    }

    private function check(School $branch, array $options = []): int
    {
        return Artisan::call('finance:cutover-check', ['branch' => $branch->id, '--cutover' => '2026-11-25'] + $options);
    }
}
