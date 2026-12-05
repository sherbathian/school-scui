# R37-D · Paid v4 defaulters report

Status: Approved by Tahir on 2 Dec 2026. Merged in PR #80. Depends on R37-C. Frontend build: yes. Estimated implementation: 250–440 changed lines.

## Goal
Add the approved v4 overdue listing to the paid Report Centre.

## Approved policy
- Use the R37-C rows, currency, as-of date, filters and sorting for one branch. Keep the same student, guardian and nested charge fields, with no guardian phone.
- Show total overdue, student count and overdue by class on screen and in the A4 print view. The CSV contains the complete filtered student rows, UTF-8 BOM, formula-escaped cells and two-decimal PKR amounts.
- Require an active branch membership, an eligible non-student Report Centre role, `reports.view`, paid Reports access, enabled Fees, `fees.view` and v4 Finance read access on each format.
- Reports are read-only. CSV and print follow the existing Report Centre pattern without audit writes.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/AdminReportController.php`, `backend/app/Services/V4OverdueBalances.php`, `backend/resources/js/pages/Admin/Reports.jsx`, `backend/routes/admin.php`, `backend/tests/Feature/ReportCentreTest.php`.

## Touch

`backend/app/Http/Controllers/AdminReportController.php`, `backend/resources/js/pages/Admin/Reports.jsx`, `backend/tests/Feature/V4DefaultersReportTest.php`. Approved additions are the R37-C service extraction, named admin CSV and print routes, one Blade print view and this brief. Ask before any other edit. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Reuse the R37-C query for a branch report, CSV and print. Apply Reports and Fees checks to each direct export.

## Tests first and acceptance
Assert on-screen, CSV and print rows match for the same cutoff. Deny foreign branches, wrong roles and branches without the required modules.

## Out of scope
Multi-branch finance totals and bulk reminders. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
