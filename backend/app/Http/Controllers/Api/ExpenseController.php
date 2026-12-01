<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\School;
use App\Services\BranchAccountingPeriods;
use App\Services\BranchFinanceAvailability;
use App\Services\BranchJournal;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ExpenseController extends Controller
{
    public function heads(Request $request, int $school): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'view');

        return response()->json(['data' => $record->expenseHeads()->withCount('expenses')->orderBy('title')->get()]);
    }

    public function storeHead(Request $request, int $school): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150', Rule::unique('expense_heads', 'title')->where(fn (Builder $query) => $query->where('school_id', $record->id))],
            'description' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => $record->expenseHeads()->create($validated)], 201);
    }

    public function updateHead(Request $request, int $school, int $head): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $headRecord = $record->expenseHeads()->findOrFail($head);
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:150', Rule::unique('expense_heads', 'title')->where(fn (Builder $query) => $query->where('school_id', $record->id))->ignore($headRecord->id)],
            'description' => ['nullable', 'string'],
        ]);
        $headRecord->update($validated);

        return response()->json(['data' => $headRecord->refresh()->loadCount('expenses')]);
    }

    public function destroyHead(Request $request, int $school, int $head): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $headRecord = $record->expenseHeads()->findOrFail($head);
        abort_if($headRecord->expenses()->exists(), 422, 'This expense head is in use and cannot be deleted.');
        $headRecord->delete();

        return response()->json([], 204);
    }

    public function index(Request $request, int $school): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'view');
        $query = $record->expenses()->with('head:id,title')->orderByDesc('expense_date')->orderByDesc('id');
        $filters = $request->validate(['date_from' => ['nullable', 'date'], 'date_to' => ['nullable', 'date', 'after_or_equal:date_from']]);
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($filter) use ($search) {
                $filter->where('name', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('head', fn ($head) => $head->where('title', 'like', "%{$search}%"));
            });
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('expense_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('expense_date', '<=', $filters['date_to']);
        }

        $expenses = $query->get();
        $entries = DB::table('branch_journal_entries')->where('school_id', $school);
        $originals = (clone $entries)->where('source_key', 'like', 'expense:%')->pluck('id', 'source_key');
        $settlements = (clone $entries)->where('source_key', 'like', 'expense-settlement:%')->pluck('id', 'source_key');
        $reversals = (clone $entries)->where('source_key', 'like', 'reversal:%')->pluck('id', 'source_key');
        $unpaid = DB::table('branch_journal_lines')->whereIntegerInRaw('entry_id', $originals->values())
            ->where('account', 'supplier_payables')->pluck('entry_id')->flip();

        return response()->json([
            'data' => $expenses->map(function (Expense $expense) use ($originals, $settlements, $reversals, $unpaid): array {
                $entry = $originals->get("expense:{$expense->id}");
                $status = match (true) {
                    $entry === null => null,
                    $reversals->has("reversal:{$entry}") => 'reversed',
                    $unpaid->has($entry) && ! $settlements->has("expense-settlement:{$expense->id}") => 'unpaid',
                    default => 'paid',
                };

                return $this->expenseData($expense) + ['journal_status' => $status];
            })->values(),
            'journal_enabled' => app(BranchFinanceAvailability::class)->allows($school),
        ]);
    }

    public function store(
        Request $request,
        int $school,
        BranchFinanceAvailability $finance,
        BranchAccountingPeriods $calendar,
        BranchJournal $journal,
    ): JsonResponse {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $journalEnabled = $finance->allows($school);
        $rules = $this->expenseRules($record);
        if ($journalEnabled) {
            abort_unless($finance->allows($school, writing: true), 403, 'Branch finance writes are paused.');
            $rules['payment_account'] = ['required', Rule::in(['cash', 'bank', 'supplier_payables'])];
            $rules['expense_date'] = ['required', 'date_format:Y-m-d'];
            $rules['amount'][] = 'decimal:0,2';
        }
        $validated = $request->validate($rules);
        $file = $validated['attachment'] ?? null;
        $account = $validated['payment_account'] ?? null;
        unset($validated['attachment'], $validated['payment_account']);
        if ($file) {
            $validated['attachment_path'] = $file->store("expenses/{$school}", 'local');
        }
        try {
            $expense = DB::transaction(function () use ($record, $validated, $account, $calendar, $journal, $request): Expense {
                if ($account !== null) {
                    $period = $calendar->current($record->id);
                    if ($validated['expense_date'] < $period['starts_on'] || $validated['expense_date'] > $period['accounting_date']) {
                        throw ValidationException::withMessages(['expense_date' => 'Use a date in the open accounting period through today.']);
                    }
                }
                $expense = $record->expenses()->create($validated)->load('head:id,title');
                if ($account !== null) {
                    $minor = (int) str_replace('.', '', $expense->amount);
                    $journal->post($record->id, $validated['expense_date'], "expense:{$expense->id}", [
                        'other_expense' => $minor,
                        $account => -$minor,
                    ], $request->user()->id);
                }

                return $expense;
            }, 3);
        } catch (Throwable $error) {
            if (! empty($validated['attachment_path'])) {
                Storage::disk('local')->delete($validated['attachment_path']);
            }
            throw $error;
        }

        return response()->json(['data' => $this->expenseData($expense)], 201);
    }

    public function update(Request $request, int $school, int $expense): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $expenseRecord = $record->expenses()->findOrFail($expense);
        $this->assertUnposted($school, $expense);
        $validated = $request->validate($this->expenseRules($record, true));
        $file = $validated['attachment'] ?? null;
        unset($validated['attachment']);
        if ($file) {
            if ($expenseRecord->attachment_path) {
                Storage::disk('local')->delete($expenseRecord->attachment_path);
            }
            $validated['attachment_path'] = $file->store("expenses/{$school}", 'local');
        }
        $expenseRecord->update($validated);

        return response()->json(['data' => $this->expenseData($expenseRecord->refresh()->load('head:id,title'))]);
    }

    public function destroy(Request $request, int $school, int $expense): JsonResponse
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $expenseRecord = $record->expenses()->findOrFail($expense);
        $this->assertUnposted($school, $expense);
        if ($expenseRecord->attachment_path) {
            Storage::disk('local')->delete($expenseRecord->attachment_path);
        }
        $expenseRecord->delete();

        return response()->json([], 204);
    }

    public function settle(Request $request, int $school, int $expense, BranchAccountingPeriods $calendar, BranchJournal $journal): JsonResponse
    {
        $this->authorizeJournalChange($request, $school, $expense);
        $data = $request->validate(['payment_account' => ['required', Rule::in(['cash', 'bank'])]]);
        $account = $data['payment_account'];

        $id = DB::transaction(function () use ($school, $expense, $calendar, $journal, $account, $request): int {
            $calendar->lockBranch($school);
            $entries = DB::table('branch_journal_entries')->where('school_id', $school);
            $original = (clone $entries)->where('source_key', "expense:{$expense}")->value('id');
            abort_if($original === null || (clone $entries)->where('source_key', "reversal:{$original}")->exists(), 409, 'The expense has no outstanding journal posting.');
            $amount = DB::table('branch_journal_lines')->where('entry_id', $original)->where('account', 'supplier_payables')->value('amount_minor');
            abort_if($amount === null, 409, 'Only unpaid expenses can be settled.');
            $existing = (clone $entries)->where('source_key', "expense-settlement:{$expense}")->first();
            if ($existing !== null) {
                abort_unless(DB::table('branch_journal_lines')->where('entry_id', $existing->id)->where('account', $account)->exists(),
                    409, 'The expense has already been settled from another account.');

                return (int) $existing->id;
            }

            $date = $calendar->current($school)['accounting_date'];

            return $journal->post($school, $date, "expense-settlement:{$expense}", ['supplier_payables' => -(int) $amount, $account => (int) $amount], $request->user()->id);
        }, 3);

        return response()->json(['data' => ['entry_id' => $id]]);
    }

    public function reverse(Request $request, int $school, int $expense, BranchAccountingPeriods $calendar, BranchJournal $journal): JsonResponse
    {
        $this->authorizeJournalChange($request, $school, $expense);
        $id = DB::transaction(function () use ($school, $expense, $calendar, $journal, $request): int {
            $calendar->lockBranch($school);
            $entries = DB::table('branch_journal_entries')->where('school_id', $school);
            $original = (clone $entries)->where('source_key', "expense:{$expense}")->value('id');
            abort_if($original === null, 409, 'The expense has no journal posting.');
            $existing = (clone $entries)->where('source_key', "reversal:{$original}")->value('id');
            if ($existing !== null) {
                return (int) $existing;
            }

            $date = $calendar->current($school)['accounting_date'];
            $actor = $request->user()->id;
            $settlement = (clone $entries)->where('source_key', "expense-settlement:{$expense}")->value('id');
            if ($settlement !== null) {
                $journal->reverse($school, (int) $settlement, $date, $actor);
            }

            return $journal->reverse($school, (int) $original, $date, $actor);
        }, 3);

        return response()->json(['data' => ['entry_id' => $id]]);
    }

    private function authorizeJournalChange(Request $request, int $school, int $expense): void
    {
        $record = $this->accessibleSchool($request, $school, 'manage');
        $record->expenses()->findOrFail($expense);
        abort_unless(app(BranchFinanceAvailability::class)->allows($school, writing: true), 403);
    }

    public function attachment(int $school, int $expense): StreamedResponse
    {
        $expenseRecord = Expense::query()->where('school_id', $school)->findOrFail($expense);
        abort_unless($expenseRecord->attachment_path && Storage::disk('local')->exists($expenseRecord->attachment_path), 404);

        return Storage::disk('local')->response($expenseRecord->attachment_path);
    }

    private function expenseRules(School $school, bool $partial = false): array
    {
        return [
            'expense_head_id' => [$partial ? 'sometimes' : 'required', 'integer', Rule::exists('expense_heads', 'id')->where('school_id', $school->id)],
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:180'],
            'description' => ['nullable', 'string'],
            'invoice_number' => ['nullable', 'string', 'max:100', Rule::unique('expenses', 'invoice_number')->where(fn (Builder $query) => $query->where('school_id', $school->id))->ignore(request()->route('expense'))],
            'expense_date' => [$partial ? 'sometimes' : 'required', 'date'],
            'amount' => [$partial ? 'sometimes' : 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /** @return array<string, mixed> */
    private function expenseData(Expense $expense): array
    {
        return [...$expense->only(['id', 'expense_head_id', 'name', 'description', 'invoice_number', 'amount', 'attachment_path']),
            'expense_date' => $expense->expense_date?->toDateString(),
            'expense_head' => $expense->head?->title,
            'attachment_url' => $expense->attachment_path ? URL::temporarySignedRoute('expenses.attachment', now()->addMinutes(30), ['school' => $expense->school_id, 'expense' => $expense->id], absolute: false) : null,
        ];
    }

    private function accessibleSchool(Request $request, int $school, string $ability): School
    {
        $schools = $request->user()->isSuperAdmin() ? School::query() : $request->user()->activeSchools();
        $record = $schools->whereKey($school)->firstOrFail();
        Gate::authorize($ability, $record);

        return $record;
    }

    private function assertUnposted(int $school, int $expense): void
    {
        abort_if(DB::table('branch_journal_entries')->where('school_id', $school)->where('source_key', "expense:{$expense}")->exists(),
            409, 'This expense is posted to the journal. A correction requires a reversal.');
    }
}
