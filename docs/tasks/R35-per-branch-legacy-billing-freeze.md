# R35 · Per-branch legacy billing freeze

Status: Approved by Tahir on 1 Dec 2026. Merged in PR #78. Depends on R31 merged and R7-C enablement. Frontend build: no.

## Goal

When a branch is enabled for v4 finance, stop all writes to the legacy cents-based invoices and payments for that branch. Reads stay available. This keeps new money out of the legacy tables while v4 charges, receipts and the journal become the only live finance path.

## Approved policy

- The freeze applies only when `BranchFinanceAvailability::allows($school, writing: true)` permits v4 receipt posting for the branch. Finance in read-only mode leaves legacy writes available. Pausing server-wide v4 writes lifts the freeze.
- Frozen writes include legacy invoice issue and void, legacy payment posting, and legacy fee type changes for that branch. Reads, exports and the reconciliation reports keep working.
- A blocked request returns a clear message saying the branch uses v4 finance. It writes nothing.
- Historical archive imports into legacy tables for an enabled branch need separate approval. Do not allow or change them here.
- Do not delete, convert or alter any legacy record.

## Read

- `AGENTS.md`
- `docs/R6-billing-source-inventory.md` (the list of legacy writers)
- `backend/app/Http/Controllers/Api/FeeInvoiceController.php`
- `backend/app/Http/Controllers/Api/LegacyFeeTypeController.php`
- `backend/app/Http/Controllers/Api/FamilyFeeReceiptController.php`
- The R7-C code that reads the branch finance enablement flag

## Touch

- `backend/app/Services/LegacyBillingFreeze.php` (new)
- The legacy invoice, payment and fee type write paths named above (guard only)
- `backend/tests/Feature/LegacyBillingFreezeTest.php` (new)
- `docs/PROGRESS.md` and `docs/DECISIONS.md`

If another legacy writer turns up in the source inventory, list it and get approval before editing it.

## Tests first and acceptance

1. An enabled branch gets a clear refusal for each frozen write, including direct API requests, and nothing is written.
2. A non-enabled branch still writes as before.
3. Another branch's enablement does not affect this branch.
4. Reads and exports still work for an enabled branch.
5. Existing legacy rows are byte-for-byte unchanged after the tests.

## Retirement gate (documentation only, no code)

Legacy tables are retired only after a clean month-end close and an R7-A parallel reconciliation report with zero unexplained variance for two to three consecutive months. Add this checklist to `docs/PROGRESS.md`. Retirement itself is a separate, later brief.
