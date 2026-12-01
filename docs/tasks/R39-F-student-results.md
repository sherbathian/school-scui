# R39-F · Released student results

Status: Proposed, awaiting Tahir. Depends on R39-E and student visibility approval. Frontend build: yes. Estimated implementation: 210–390 changed lines.

## Goal
Show a linked student their own released results.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve which released fields and print links students can see, and when access starts and ends.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/routes/admin.php`, `backend/app/Http/Controllers/AdminDashboardController.php`, `backend/app/Models/User.php`, `backend/app/Models/ExamResultRelease.php`, `backend/resources/js/pages/Admin/Dashboard.jsx`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/StudentResultController.php`, `backend/resources/js/pages/Admin/Dashboard.jsx`, `backend/resources/js/pages/Admin/StudentResults.jsx`, `backend/tests/Feature/StudentResultAccessTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Use the existing branch-student account link. Expose only approved released results for that student and apply the same scope to direct print requests.

## Tests first and acceptance
Check linked student access, refusal for other students and branches, hidden drafts, revoked enrollment/account behavior as approved, and direct URL denial.

## Out of scope
Guardian accounts and unreleased previews. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
