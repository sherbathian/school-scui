# R39-G2 · Released guardian report cards

Status: Approved by Tahir. Merged in PR #122. Depends on R39-G1. Frontend build: yes. Estimated implementation: 210–390 changed lines.

## Goal
Allow verified guardians to see the approved released results of linked students.

## Approved policy
Signed-in guardians can open Results from My account. Each view or print request requires an active verified guardian link for the student and an enabled Exams module in the active branch. Show only active releases containing the student, with the same current enrollment and academic year limits as student results. Use the student report card fields and layout. Print one linked student’s card at a time. Revocation applies immediately. Use synthetic test records.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Services/GuardianResultAccess.php`, `backend/app/Models/ExamResultRelease.php`, `backend/app/Http/Controllers/ExamReportCardController.php`, `backend/routes/admin.php`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/GuardianResultController.php`, `backend/resources/js/pages/Admin/GuardianResults.jsx`, `backend/tests/Feature/GuardianReleasedResultTest.php`. Tahir also approved changes to `backend/resources/js/pages/Admin/StudentResults.jsx` and `backend/resources/views/directory/dashboard.blade.php` for the shared report card and account entry point. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Show released results only after the verified link and scope are checked for every request. Reuse the approved report card renderer if print is allowed.

## Tests first and acceptance
Cover a verified guardian with multiple linked students, denial for unrelated students or branches, immediate revocation, hidden drafts, and direct print authorization.

## Out of scope
Guardian account provisioning screens, public links and push delivery. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
