<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use App\Services\BranchAccountingPeriods;
use App\Services\BranchJournal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class BranchJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_balanced_entries_post_once_per_branch(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 1)->setTime(10, 0));
        $first = School::factory()->create();
        $second = School::factory()->create();
        $actor = User::factory()->create();
        $calendar = app(BranchAccountingPeriods::class);
        foreach ([$first, $second] as $school) {
            $calendar->configureTimezone($school->id, 'Asia/Karachi');
            $calendar->open($actor->id, $school->id, '2026-12');
        }
        $journal = app(BranchJournal::class);
        $lines = ['utilities_expense' => 2500, 'cash' => -2500];

        $id = $journal->post($first->id, '2026-12-01', 'expense:1', $lines);
        $this->assertSame($id, $journal->post($first->id, '2026-12-01', 'expense:1', array_reverse($lines, true)));
        $this->assertNotSame($id, $journal->post($second->id, '2026-12-01', 'expense:1', $lines));
        $this->assertDatabaseCount('branch_journal_entries', 2);
        $this->assertDatabaseCount('branch_journal_lines', 4);
        $this->assertSame(0, (int) DB::table('branch_journal_lines')->where('entry_id', $id)->sum('amount_minor'));
    }

    public function test_rejects_reusing_a_source_for_a_different_amount(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 1)->setTime(10, 0));
        $school = School::factory()->create();
        $actor = User::factory()->create();
        $calendar = app(BranchAccountingPeriods::class);
        $calendar->configureTimezone($school->id, 'Asia/Karachi');
        $calendar->open($actor->id, $school->id, '2026-12');
        $journal = app(BranchJournal::class);
        $journal->post($school->id, '2026-12-01', 'expense:1', ['cash' => -100, 'utilities_expense' => 100]);

        $this->expectException(InvalidArgumentException::class);
        $journal->post($school->id, '2026-12-01', 'expense:1', ['cash' => -200, 'utilities_expense' => 200]);
    }

    public function test_reversal_offsets_the_original_lines_once_and_is_branch_scoped(): void
    {
        $this->travelTo(now('UTC')->setDate(2026, 12, 1)->setTime(10, 0));
        $school = School::factory()->create();
        $foreign = School::factory()->create();
        $actor = User::factory()->create();
        $calendar = app(BranchAccountingPeriods::class);
        $calendar->configureTimezone($school->id, 'Asia/Karachi');
        $calendar->open($actor->id, $school->id, '2026-12');
        $journal = app(BranchJournal::class);
        $original = $journal->post($school->id, '2026-12-01', 'expense:1', ['cash' => -2500, 'utilities_expense' => 2500]);

        $reversal = $journal->reverse($school->id, $original, '2026-12-01');
        $this->assertNotSame($original, $reversal);
        $this->assertSame($reversal, $journal->reverse($school->id, $original, '2026-12-01'));
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $reversal, 'account' => 'cash', 'amount_minor' => 2500]);
        $this->assertDatabaseHas('branch_journal_lines', ['entry_id' => $reversal, 'account' => 'utilities_expense', 'amount_minor' => -2500]);
        $this->assertDatabaseCount('branch_journal_entries', 2);

        $this->expectException(InvalidArgumentException::class);
        $journal->reverse($foreign->id, $original, '2026-12-01');
    }

    public function test_rejects_unbalanced_entries(): void
    {
        $school = School::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        app(BranchJournal::class)->post($school->id, '2026-12-01', 'expense:1', ['cash' => -200, 'utilities_expense' => 100]);
    }
}
