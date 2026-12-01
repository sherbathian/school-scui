<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\BranchAccountingPeriods;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpenseJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_expenses_require_a_payment_choice_and_post_balanced_entries(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 1)->setTime(10, 0));
        $school = School::factory()->create();
        $admin = User::factory()->create();
        $admin->schools()->attach($school, ['role' => 'school_admin']);
        config(['billing.receipt_pilot' => ['branch_id' => $school->id, 'currency' => 'PKR']]);
        $head = $school->expenseHeads()->create(['title' => 'Supplies']);
        $this->actingAs($admin, 'sanctum');
        $path = "/api/schools/{$school->id}/expenses";
        $payload = ['name' => 'Supplies', 'expense_head_id' => $head->id, 'expense_date' => '2026-12-01', 'amount' => '123.45'];

        $this->postJson($path, $payload)->assertUnprocessable()->assertJsonValidationErrors('payment_account');
        $calendar = app(BranchAccountingPeriods::class);
        $calendar->configureTimezone($school->id, 'Asia/Karachi');
        $this->postJson($path, $payload + ['payment_account' => 'cash'])->assertUnprocessable()->assertJsonValidationErrors('period');
        $this->assertDatabaseCount('expenses', 0);

        $calendar->open($admin->id, $school->id, '2026-12');
        foreach (['cash', 'bank', 'supplier_payables'] as $account) {
            $id = $this->postJson($path, $payload + ['payment_account' => $account])->assertCreated()->json('data.id');
            $entry = DB::table('branch_journal_entries')->where('school_id', $school->id)->where('source_key', "expense:{$id}")->sole();
            $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry->id, 'account' => 'other_expense', 'amount_minor' => 12345]);
            $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry->id, 'account' => $account, 'amount_minor' => -12345]);
            $this->patchJson("$path/$id", ['amount' => '100.00'])->assertConflict();
            $this->deleteJson("$path/$id")->assertConflict();
        }
        $this->assertDatabaseCount('branch_journal_entries', 3);
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.journal_status', 'unpaid');
        $payment = "$path/$id/settlement";
        $settlement = $this->postJson($payment, ['payment_account' => 'bank'])->assertOk()->json('data.entry_id');
        $this->postJson($payment, ['payment_account' => 'bank'])->assertOk()->assertJsonPath('data.entry_id', $settlement);
        $this->postJson($payment, ['payment_account' => 'cash'])->assertConflict();
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.journal_status', 'paid');
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $settlement, 'account' => 'supplier_payables', 'amount_minor' => 12345]);
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $settlement, 'account' => 'bank', 'amount_minor' => -12345]);

        $reversal = $this->postJson("$path/$id/journal-reversal")->assertOk()->json('data.entry_id');
        $this->postJson("$path/$id/journal-reversal")->assertOk()->assertJsonPath('data.entry_id', $reversal);
        $this->postJson($payment, ['payment_account' => 'bank'])->assertConflict();
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $reversal, 'account' => 'other_expense', 'amount_minor' => -12345]);
        $this->getJson($path)->assertOk()->assertJsonPath('data.0.journal_status', 'reversed');
        $this->assertDatabaseCount('branch_journal_entries', 6);
        $this->assertDatabaseHas('expenses', ['id' => $id]);
    }
}
