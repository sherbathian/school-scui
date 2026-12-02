# R38-A · Staff attendance records and API

Status: Approved by Tahir. Implementation in review. Frontend build: no. Estimated implementation: 320–470 changed lines.

## Goal
Record and read branch-scoped staff attendance through an authorized API.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Store one record per branch, staff member and date. Accept today or earlier using the student attendance rule (application timezone, UTC).
- The register includes active staff who have joined by the selected date. Saving requires a status for every eligible staff member. Reject foreign, inactive, duplicate or missing staff IDs.
- Accept present, absent, late and leave. Leave has no effect on leave balances. Corrections update the last editor, timestamp and optional note (200 characters, escaped on output). Identical retries leave records unchanged.
- The existing Attendance module gates both routes. Branch Admins can view and save. Owners and group admins can view. An owner with a separate Branch Admin role can save through that role's scoped grant. Attendance remains writable during subscription grace.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/AttendanceController.php`, `backend/app/Http/Controllers/Api/StaffController.php`, `backend/app/Models/Staff.php`, `backend/routes/api.php`, `backend/tests/Feature/AttendanceManagementTest.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/StaffAttendanceController.php`, `backend/app/Models/StaffAttendanceRecord.php`, `backend/database/migrations/<dated>_create_staff_attendance_records.php`, `backend/app/Http/Middleware/RequireSchoolPermission.php`, `backend/tests/Feature/StaffAttendanceApiTest.php`. Approved additions are the one-line exclusion and comment in `User::ownerPermissions()`. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Use existing staff records, approved branch day rules and transactional writes. Add integrity constraints appropriate to the approved granularity.

## Tests first and acceptance
Prove save and correction behavior, repeated writes, branch and module denial, invalid dates and statuses, and rejection of foreign staff IDs.

## Out of scope
Staff register UI, payroll, devices, and leave automation. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
