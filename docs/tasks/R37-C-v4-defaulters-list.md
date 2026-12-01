# R37-C · V4 defaulters list

Status: Proposed, awaiting Tahir. Depends on R31, R32 and overdue policy approval. Frontend build: yes. Estimated implementation: 300–450 changed lines.

## Goal
Show authorized branch users who has an overdue v4 balance.

## Approved policy
Use v4 charges, posted receipts and the branch journal. Preserve existing branch, finance and module checks. Legacy cents billing is frozen.
**Proposed, awaiting Tahir:** Approve cutoff, due-day boundary, grouping, monetary adjustments and fields visible to branch users.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/StudentFeeCharge.php`, `backend/app/Services/PostFamilyReceipt.php`, `backend/app/Services/BranchFinanceReconciliationReport.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/routes/api.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/V4DefaultersController.php`, `backend/app/Services/V4OverdueBalances.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/tests/Feature/V4DefaultersTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Build one scoped balance query using net, effective allocations and reversals. Display a paginated list with only approved filters and fields.

## Tests first and acceptance
Cover overdue and not-due boundaries, full and partial payment, reversal before and after cutoff, zero balances, and foreign-branch and module denial.

## Out of scope
CSV, print and organisation totals. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
