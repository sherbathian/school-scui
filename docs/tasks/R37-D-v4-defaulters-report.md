# R37-D · Paid v4 defaulters report

Status: Proposed, awaiting Tahir. Depends on R37-C. Frontend build: yes. Estimated implementation: 250–440 changed lines.

## Goal
Add the approved v4 overdue listing to the paid Report Centre.

## Approved policy
Use v4 charges, posted receipts and the branch journal. Preserve existing branch, finance and module checks. Legacy cents billing is frozen. Reports remains paid.
**Proposed, awaiting Tahir:** Approve totals, cutoff defaults, export fields, and whether organisation consolidation is needed later.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/AdminReportController.php`, `backend/app/Services/V4OverdueBalances.php`, `backend/resources/js/pages/Admin/Reports.jsx`, `backend/routes/admin.php`, `backend/tests/Feature/ReportCentreTest.php`.

## Touch

`backend/app/Http/Controllers/AdminReportController.php`, `backend/resources/js/pages/Admin/Reports.jsx`, `backend/tests/Feature/V4DefaultersReportTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Reuse the R37-C query for a branch report, CSV and print. Apply Reports and Fees checks to each direct export.

## Tests first and acceptance
Assert on-screen, CSV and print rows match for the same cutoff. Deny foreign branches, wrong roles and branches without the required modules.

## Out of scope
Multi-branch finance totals and bulk reminders. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
