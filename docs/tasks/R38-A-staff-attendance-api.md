# R38-A · Staff attendance records and API

Status: Proposed, awaiting Tahir. Depends on staff attendance policy approval. Frontend build: no. Estimated implementation: 320–470 changed lines.

## Goal
Record and read branch-scoped staff attendance through an authorized API.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve date and record granularity, statuses, allowed editors, correction history and whether leave affects the register.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/AttendanceController.php`, `backend/app/Http/Controllers/Api/StaffController.php`, `backend/app/Models/Staff.php`, `backend/routes/api.php`, `backend/tests/Feature/AttendanceManagementTest.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/StaffAttendanceController.php`, `backend/app/Models/StaffAttendanceRecord.php`, `backend/database/migrations/<dated>_create_staff_attendance_records.php`, `backend/app/Http/Middleware/RequireSchoolPermission.php`, `backend/tests/Feature/StaffAttendanceApiTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Use existing staff records, approved branch day rules and transactional writes. Add integrity constraints appropriate to the approved granularity.

## Tests first and acceptance
Prove save and correction behavior, repeated writes, branch and module denial, invalid dates and statuses, and rejection of foreign staff IDs.

## Out of scope
Staff register UI, payroll, devices, and leave automation. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
