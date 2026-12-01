<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\BranchJournal;
use App\Services\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BranchAccountingPeriodApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_branch_calendar_requires_an_explicit_grant_and_audits_transitions_once(): void
    {
        $branch = School::factory()->create(['status' => 'active']);
        $other = School::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['is_active' => true]);
        $user->schools()->attach($branch, ['role' => 'admin', 'is_active' => true]);
        app(SchoolRoles::class)->ensureDefaults($branch);
        setPermissionsTeamId($branch->id);
        $user->assignRole(Role::query()->where('team_id', $branch->id)->where('name', 'admin')->firstOrFail());
        setPermissionsTeamId(0);

        $url = "/api/schools/{$branch->id}/accounting-periods";
        $grant = 'fees.period.manage';
        $this->getJson($url)->assertUnauthorized();
        $this->getJson("$url/overview")->assertUnauthorized();
        $this->actingAs($user, 'web')->getJson($url)->assertForbidden();
        $this->patchJson("$url/timezone", ['timezone' => 'Asia/Karachi'])->assertForbidden();
        $this->getJson("$url/overview")->assertForbidden();
        setPermissionsTeamId($branch->id);
        $user->givePermissionTo($grant);
        setPermissionsTeamId(0);
        $this->getJson($url)->assertForbidden();
        config(['billing.receipt_pilot' => ['branch_id' => $branch->id, 'currency' => 'PKR']]);
        $this->getJson("/api/schools/{$other->id}/accounting-periods")->assertNotFound();
        $this->assertDatabaseCount('branch_accounting_settings', 0);

        $this->travelTo(Carbon::parse('2026-11-29 12:00:00', 'UTC'));
        $this->getJson($url)->assertOk()->assertJsonPath('data.timezone', null)->assertJsonCount(0, 'data.periods');
        $this->postJson($url, ['month' => '2026-11'])->assertUnprocessable();
        $this->patchJson("$url/timezone", ['timezone' => 'Bad/Zone'])->assertUnprocessable();
        $this->patchJson("$url/timezone", ['timezone' => 'Asia/Karachi'])->assertNoContent();
        $id = $this->postJson($url, ['month' => '2026-11'])->assertOk()->json('data.period_id');
        $this->postJson($url, ['month' => '2026-11'])->assertOk()->assertJsonPath('data.period_id', $id);
        $this->patchJson("$url/timezone", ['timezone' => 'UTC'])->assertUnprocessable();
        $this->postJson("$url/$id/close")->assertUnprocessable();
        $this->assertDatabaseCount('branch_accounting_period_events', 1);

        $opening = "$url/opening-balances";
        $balances = [
            'posted_on' => '2026-11-01', 'cash_minor' => 12000, 'bank_minor' => 50000,
            'receivables_minor' => 30000, 'payables_minor' => 10000,
        ];
        $this->postJson("/api/schools/{$other->id}/accounting-periods/opening-balances", $balances)->assertNotFound();
        $entry = $this->postJson($opening, $balances)->assertOk()->json('data.entry_id');
        $this->postJson($opening, $balances)->assertOk()->assertJsonPath('data.entry_id', $entry);
        $this->postJson($opening, array_replace($balances, ['cash_minor' => 1]))->assertConflict();
        $this->assertDatabaseHas('branch_journal_entries', ['id' => $entry, 'school_id' => $branch->id, 'actor_id' => $user->id]);
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry, 'account' => 'opening_equity', 'amount_minor' => -82000]);
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $entry, 'account' => 'supplier_payables', 'amount_minor' => -10000]);
        $this->assertDatabaseCount('branch_journal_entries', 1);
        $overview = "$url/overview?from=2026-11-15&to=2026-11-30";
        $this->getJson($overview)->assertOk()
            ->assertJsonPath('data.balances.cash', '12000')
            ->assertJsonPath('data.balances.supplier_payables', '10000')
            ->assertJsonPath('data.activity.fee_income', '0')
            ->assertJsonCount(0, 'data.journal.data');
        $this->getJson("$url/overview?from=2026-11-01&to=2026-11-30")->assertOk()
            ->assertJsonPath('data.journal.data.0.id', $entry)
            ->assertJsonCount(5, 'data.journal.data.0.lines');
        $this->getJson("/api/schools/{$other->id}/accounting-periods/overview")->assertNotFound();
        $journal = app(BranchJournal::class);
        $journal->post($branch->id, '2026-11-29', 'fee-charge:1', ['student_receivables' => 2500, 'fee_income' => -2500]);
        $journal->post($branch->id, '2026-11-29', 'expense:1', ['other_expense' => 400, 'cash' => -400]);
        $this->getJson($overview)->assertOk()
            ->assertJsonPath('data.balances.cash', '11600')
            ->assertJsonPath('data.balances.student_receivables', '32500')
            ->assertJsonPath('data.activity.fee_income', '2500')
            ->assertJsonPath('data.activity.expenses', '400')
            ->assertJsonPath('data.activity.net_income', '2100');

        $fees = DB::table('modules')->where('slug', 'fees')->value('id');
        DB::table('school_modules')->insert(['school_id' => $branch->id, 'module_id' => $fees, 'is_enabled' => false]);
        $this->getJson($url)->assertForbidden();
        $this->postJson("$url/$id/close")->assertForbidden();
        DB::table('school_modules')->where('school_id', $branch->id)->where('module_id', $fees)->delete();

        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'UTC'));
        $this->postJson("$url/$id/close")->assertNoContent();
        $this->postJson("$url/$id/close")->assertNoContent();
        $this->postJson($url, ['month' => '2026-11'])->assertUnprocessable();
        $this->postJson($url, ['month' => '2026-12'])->assertOk();
        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.timezone', 'Asia/Karachi')
            ->assertJsonPath('data.periods.0.status', 'open')
            ->assertJsonPath('data.periods.0.month', '2026-12')
            ->assertJsonPath('data.periods.1.status', 'closed');
        $this->assertDatabaseCount('branch_accounting_period_events', 3);
    }
}
