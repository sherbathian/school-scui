# R39-A · Exam setup

Status: Proposed, awaiting Tahir. Depends on exam scope and module approval. Frontend build: yes. Estimated implementation: 350–475 changed lines.

## Goal
Create a branch exam and associate subjects with eligible academic records.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve exam scope, naming, schedule fields, subject maximums and setup authority.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/routes/api.php`, `backend/app/Models/Grade.php`, `backend/app/Models/Subject.php`, `backend/app/Models/SchoolSession.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/ExamController.php`, `backend/app/Models/Exam.php`, `backend/database/migrations/<dated>_create_exam_setup_tables_and_register_access.php`, `backend/app/Http/Middleware/RequireSchoolPermission.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/ExamSetup.jsx`, `backend/tests/Feature/ExamSetupTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add setup CRUD and a minimal workspace view. Reuse existing grade, subject and session ownership checks. Keep exam and subject configuration scoped to the same branch.

## Tests first and acceptance
Test valid setup, invalid or foreign subjects/sessions, disabled module and denied role. Verify the selected branch and session in the UI.

## Out of scope
Marks, grade calculation, report cards, release and portal access. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
