# R39-F · Released student results

Status: Approved by Tahir. Merged in PR #102. Depends on R39-E. Frontend build: yes. Estimated implementation: 210–390 changed lines.

## Goal
Show a linked student their own released results.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Linked students can see and print only their own exam results while their release, account link and enrollment in the released section are active.
- Show saved subject marks and grades, overall totals and result, and the release date and version. The student card omits guardian details and staff-only fields.
- Apply the same access checks to the list and direct print requests. Withdrawal, unlinking or leaving the released section ends access.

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
