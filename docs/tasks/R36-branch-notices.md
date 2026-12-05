# R36 · Branch notices

Status: Approved by Tahir on 2 Dec 2026. Merged in PR #74. Frontend build: yes. Estimated implementation: 350–475 changed lines.

## Goal
Publish and view simple branch notices for one approved audience.

## Approved policy
- Audience: active branch staff with `notices.view` or `notices.manage`. Student accounts, parents and the public are out of scope.
- Branch Admins create, edit, publish, unpublish and archive. Other eligible staff are view-only. Use the per-branch `notices` switch and enforce permissions on direct requests.
- Managers are the `admin`, `school_admin`, `owner` and `group_admin` roles. Viewing also supports `teacher`, `account`, `accountant` and `group_accountant` when granted. New default teacher and account roles inherit `notices.view`.
- Store a title up to 150 characters and plain-text body up to 5,000 characters. Escape output and preserve line breaks. Track draft, published and archived states, optional expiry date, creator, publisher and publication time.
- Expired notices are hidden from viewers and visible to managers. Archive instead of hard delete. The single approved migration registers the module and role grants without backfilling notice data.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/routes/api.php`, `backend/app/Models/School.php`, `backend/app/Services/BranchModules.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/BranchNoticeController.php`, `backend/app/Models/BranchNotice.php`, `backend/database/migrations/2026_12_03_000000_create_branch_notices_and_register_access.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/BranchNotices.jsx`, `backend/tests/Feature/BranchNoticeTest.php`, `backend/app/Models/User.php` (Operations visibility and legacy fallback only), `backend/app/Services/SchoolRoles.php` (teacher and account defaults only), and this brief. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Store a branch-owned notice and publish it through authorized writes. Show eligible notices in Branch Operations. Keep authoring and viewing in the first approved audience.

## Tests first and acceptance
Write failing tests for scoped creation, publish/view state, expiry if approved, escaped content, disabled module, and direct requests from an unauthorized role or another branch.

## Out of scope
Push delivery, public publishing, attachments and additional audiences. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
