# R39-G2 · Released guardian report cards

Status: Proposed, awaiting Tahir. Depends on R39-G1 and guardian visibility approval. Frontend build: yes. Estimated implementation: 210–390 changed lines.

## Goal
Allow verified guardians to see the approved released results of linked students.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve visible fields, entry point, term/date limits and print permissions for each linked student.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Services/GuardianResultAccess.php`, `backend/app/Models/ExamResultRelease.php`, `backend/app/Http/Controllers/ExamReportCardController.php`, `backend/routes/admin.php`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/GuardianResultController.php`, `backend/resources/js/pages/Admin/GuardianResults.jsx`, `backend/tests/Feature/GuardianReleasedResultTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Show released results only after the verified link and scope are checked for every request. Reuse the approved report card renderer if print is allowed.

## Tests first and acceptance
Cover a verified guardian with multiple linked students, denial for unrelated students or branches, immediate revocation, hidden drafts, and direct print authorization.

## Out of scope
Guardian account provisioning screens, public links and push delivery. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
