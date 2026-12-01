# R38-B · Staff attendance register

Status: Proposed, awaiting Tahir. Depends on R38-A. Frontend build: yes. Estimated implementation: 200–420 changed lines.

## Goal
Let authorized branch staff use the attendance API from Branch Operations.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Confirm filters, correction affordances and any history fields shown in the register.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/StaffAttendanceController.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/StudentRoster.jsx`, `backend/resources/js/pages/Admin/branch/StaffManagement.jsx`.

## Touch

`backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/StaffAttendanceRegister.jsx`, `backend/tests/Feature/StaffAttendanceWorkspaceTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a register with date selection and approved status controls. Use the R38-A API and show validation and save feedback.

## Tests first and acceptance
Assert workspace access props for allowed and denied roles. Verify in browser that records reload, authorized corrections persist, and a rejected or failed save is visible.

## Out of scope
Exports, payroll, and biometric attendance. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
