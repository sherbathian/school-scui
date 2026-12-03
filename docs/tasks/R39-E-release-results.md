# R39-E · Audited result release

Status: Approved by Tahir. Backend merged in PR #100. Release controls in review. Depends on R39-D. Frontend build: yes. Estimated implementation: 270–440 changed lines.

## Goal
Record a controlled, auditable release of an approved set of results.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Branch Admins release a complete, non-empty exam grade and section. Absence counts as entered. Marks viewers can read status and history.
- Release locks marks for recorded students, including students who move sections, and protects the released grade's exam setup.
- Each release preserves its version, result hash, student IDs, counts and grading scale. Withdrawals require a reason and preserve prior versions. Release and withdrawal are audited.
- Printing an actively released section shows its release date and version. Other cards remain provisional. Delivery stays internal.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/ExamMarkController.php`, `backend/app/Http/Controllers/ExamReportCardController.php`, `backend/app/Models/BranchAuditEntry.php`, `backend/app/Models/Exam.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/ExamResultReleaseController.php`, `backend/app/Models/ExamResultRelease.php`, `backend/database/migrations/<dated>_create_exam_result_releases.php`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`, `backend/tests/Feature/ExamResultReleaseTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add the approved durable release state and audit event using a transaction. Present a release action and state only to authorized roles.

## Tests first and acceptance
Check blocked incomplete release, role and cross-branch denial, idempotency, and that later edits follow the approved release policy.

## Out of scope
Parent and student pages, notifications and public sharing. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
