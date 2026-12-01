# R37-E · Dashboard overdue indicator at cutover

Status: Proposed, awaiting Tahir. Depends on R37-C and dashboard policy approval. Frontend build: no. Estimated implementation: 95–145 changed lines.

## Goal
Prevent the dashboard from presenting legacy unpaid and monthly collection totals as current v4 figures.

## Approved policy
Use v4 charges, posted receipts and the branch journal. Preserve existing branch, finance and module checks. Legacy cents billing is frozen. The basic dashboard stays in every plan.
**Proposed, awaiting Tahir:** Decide whether to hide the old cards or replace their data with the approved v4 overdue count and posted-receipt total on finance-enabled branches. Confirm the label if replacement needs frontend changes.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/AdminDashboardController.php`, `backend/app/Services/BranchFinanceAvailability.php`, `backend/app/Services/V4OverdueBalances.php`, `backend/tests/Feature/AdminDashboardTest.php`.

## Touch

`backend/app/Http/Controllers/AdminDashboardController.php`, `backend/tests/Feature/V4DashboardOverdueTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Use the existing finance cutover signal and approved dashboard behavior. Reuse the overdue query and authoritative posted-receipt totals only if replacement is approved. Keep basic dashboard entitlements separate from paid reports.

## Tests first and acceptance
Cover v4-enabled and other branches, role and module gating, and zero overdue balances without touching legacy records.

## Out of scope
New widgets, cross-branch counts, and legacy archive changes. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
