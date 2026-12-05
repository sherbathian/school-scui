# R38-B · Staff attendance register

Status: Approved by Tahir. Merged in PRs #90 and #91. Depends on R38-A. Frontend build: yes. Estimated implementation: 200–420 changed lines.

## Goal
Let authorized branch staff use the attendance API from Branch Operations.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Show Staff attendance under Attendance in Branch Operations when the branch and permission checks allow it. Branch Admins can edit. Owners and group admins can view.
- Use UTC today as the default and latest date. Date navigation and a local name or staff-number filter apply to the register.
- Save all rows together after each has a status. Provide a bulk Present control, a 200-character note field, counts, unsaved and error feedback, and reload after saving. Display the last updated timestamp.
- Treat notes as plain text in the API and render them using React text.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/StaffAttendanceController.php`, `backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/StudentRoster.jsx`, `backend/resources/js/pages/Admin/branch/StaffManagement.jsx`.

## Touch

`backend/resources/js/pages/Admin/BranchWorkspace.jsx`, `backend/resources/js/pages/Admin/branch/StaffAttendanceRegister.jsx`, `backend/tests/Feature/StaffAttendanceWorkspaceTest.php`. Approved additions are the workspace capability in the admin route closure and the API note encoding change with its test. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a register with date selection and approved status controls. Use the R38-A API and show validation and save feedback.

## Tests first and acceptance
Assert workspace access props for allowed and denied roles. Verify in browser that records reload, authorized corrections persist, and a rejected or failed save is visible.

## Out of scope
Exports, payroll, and biometric attendance. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
