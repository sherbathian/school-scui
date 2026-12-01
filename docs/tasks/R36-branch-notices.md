# R36 · Branch notices

Status: Proposed, awaiting Tahir. Depends on notice audience and grants approval. Frontend build: yes. Estimated implementation: 350–475 changed lines.

## Goal
Publish and view simple branch notices for one approved audience.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Choose authors, publishers, viewers, plain-text fields and expiry. Confirm the module and permission names.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/routes/api.php`, `backend/app/Models/School.php`, `backend/app/Services/BranchModules.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/BranchNoticeController.php`, `backend/app/Models/BranchNotice.php`, `backend/database/migrations/<dated>_create_branch_notices_and_register_access.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/BranchNotices.jsx`, `backend/tests/Feature/BranchNoticeTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Store a branch-owned notice and publish it through authorized writes. Show eligible notices in Branch Operations. Keep authoring and viewing in the first approved audience.

## Tests first and acceptance
Write failing tests for scoped creation, publish/view state, expiry if approved, escaped content, disabled module, and direct requests from an unauthorized role or another branch.

## Out of scope
Push delivery, public publishing, attachments and additional audiences. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
