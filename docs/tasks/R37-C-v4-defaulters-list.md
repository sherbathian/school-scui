# R37-C · V4 defaulters list

Status: Approved by Tahir on 2 Dec 2026. Depends on R31, R32 and overdue policy approval. Frontend build: yes. Estimated implementation: 300–450 changed lines.

## Goal
Show authorized branch users who has an overdue v4 balance.

## Approved policy
- Use v4 net charges and receipt allocations effective through the as-of date. A reversal restores the balance on its accounting date. Use integer minor units and exclude zero and credit balances. No late fees.
- A positive balance is overdue after its stored due date. Count positive-balance charges with no due date separately. Exclude `void`, `voided`, `cancelled` and `canceled` as in R37-A.
- Default the as-of date to today in the branch accounting timezone, with `Asia/Karachi` as the fallback. Accept past dates and reject future dates.
- Group by student and show name, admission number, class, section, guardian name, total, oldest overdue due date, age in days and nested fee type, month, due date and balance. Show guardian phone only if an existing separate student-view permission applies.
- Filter by class, section, date and age (1–30, 31–60 and over 60 days). Sort by total descending, oldest due date or name. Show 50 students per page.
- Require branch membership, a non-student account, Fees, Finance read access and `fees.view`. In the receipt workspace, `overdue` remains available in read-only mode and does not require Reports.
- Show branch currency if configured and PKR otherwise. No new permission, migration or config.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/StudentFeeCharge.php`, `backend/app/Services/PostFamilyReceipt.php`, `backend/app/Services/BranchFinanceReconciliationReport.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/routes/api.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/V4DefaultersController.php`, `backend/app/Services/V4OverdueBalances.php`, `backend/resources/js/pages/Admin/branch/FinancePilot.jsx`, `backend/tests/Feature/V4DefaultersTest.php`. Tahir also approved edits to this brief and `PostedFamilyReceiptController.php` for the `overdue` workspace grant only. Ask before editing any other file. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Build one scoped balance query using net, effective allocations and reversals. Display a paginated list with only approved filters and fields.

## Tests first and acceptance
Cover overdue and not-due boundaries, full and partial payment, reversal before and after cutoff, zero balances, and foreign-branch and module denial.

## Out of scope
CSV, print and organisation totals. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
