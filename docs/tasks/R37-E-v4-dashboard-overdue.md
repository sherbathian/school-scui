# R37-E · Dashboard overdue indicator at cutover

Status: Approved by Tahir on 2 Dec 2026. Merged in PR #83. Depends on R37-C and dashboard policy approval. Frontend build: no. Estimated implementation: 95–145 changed lines.

## Goal
Prevent the dashboard from presenting legacy unpaid and monthly collection totals as current v4 figures.

## Approved policy
- Use the R35 cutover gate: v4 receipt posting must be available for the branch. Read-only Finance and a server-wide writes pause retain the existing legacy cards.
- For users already eligible for the finance cards, show Overdue (v4) with PKR and student count from R37-C, and Collected this month (v4) from PKR receipts for the branch accounting month through today. Exclude receipts with period-assigned reversals effective through today. Use integer minor units and fall back to Asia/Karachi when the branch has no timezone.
- Hide the legacy unpaid invoice card for linked students at cutover. Student dashboards retain their existing cards elsewhere.
- Keep the server-supplied labels and the basic dashboard entitlement. No migration, caching or frontend change.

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
