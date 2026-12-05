# Codex reply: R38-A approval and continuation

Paste everything below the line into Codex. Sending this is Tahir's approval of the R38-A policy and file list.

---

Tahir approves R38-A (docs/tasks/R38-A-staff-attendance-api.md) on 3 Dec 2026 with the policy and file list below. Treat them as the approved policy. Do the whole of R38-A, API only.

## Approved policy

- **Granularity:** one record per staff member, per branch, per date. Enforce with a unique index on (school_id, staff_id, attendance_date).
- **Statuses:** present, absent, late, leave. Validate on the server. No check-in or check-out times, shifts or half days.
- **Dates:** today or any past date, never future. Use the same branch day rule as student attendance (AttendanceController). Say under Decisions which timezone that rule uses.
- **Register:** the register for a date lists the branch's active staff with their saved status or null. Saving submits one status for every active staff member of that branch for that date, in one transaction, as the student register does. Reject staff ids that do not belong to the branch (foreign ids), inactive staff, duplicate ids and missing members, using the same patterns as student attendance. Report how the existing Staff model marks active, and whether it has joining or leaving dates that should limit who appears.
- **Corrections:** saving again for the same date overwrites. Keep the last editor (marked_by_user_id), the timestamps, and an optional short note per record (max 200 characters, escaped on output). No history table.
- **Leave:** entered manually as a status. It does not read or change leave balances and triggers no automation.
- **Who may save and correct:** Branch Admin only, through the new permission staff_attendance.manage, granted to the admin and school_admin built-in roles.
- **Who may view:** Branch Admin, owners and group admins, through staff_attendance.view, granted to the admin, school_admin, owner and group_admin built-in roles. Teachers, accountants and student accounts get neither permission and no access. Do not reuse attendance.manage, which teachers hold.
- **Module:** use the existing attendance module. Enforce branch membership, module enablement and the permission on the server for every route, including direct requests. During subscription grace the attendance module stays writable (R33).
- **Synthetic test data only.**

## Approved files

The R38-A Touch list: backend/routes/api.php, backend/app/Http/Controllers/Api/StaffAttendanceController.php, backend/app/Models/StaffAttendanceRecord.php, backend/app/Http/Middleware/RequireSchoolPermission.php (only if the new permissions need mapping), backend/tests/Feature/StaffAttendanceApiTest.php, docs/PROGRESS.md and docs/DECISIONS.md. Plus these:

- **One migration**, dated after the latest existing migration (for example create_staff_attendance_records_and_register_access), following the pattern of 2026_12_03_000000_create_branch_notices_and_register_access.php. It creates staff_attendance_records with foreign keys, the unique index, a status column and the note, AND registers staff_attendance.view and staff_attendance.manage and grants them to the built-in roles above in all existing branches. It must be reversible, idempotent when the grant part is run twice, and must not change any other role or data.
- docs/tasks/R38-A-staff-attendance-api.md (update Status to Approved and replace the "Proposed" lines with this policy).

Not approved without asking me: backend/app/Models/User.php, backend/app/Services/SchoolRoles.php, BranchModules.php, any UI file, any other migration, config, package or route file. R38-B (the register screen) will change User.php and SchoolRoles.php later, so do not touch them now. If newly provisioned branches would not receive the owner or group admin grants without editing SchoolRoles.php, say so under Risks and stop to ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r38/staff-attendance-api.
3. Test first. Failing tests for: save and correction of a register (overwrite, last editor and note recorded); repeated identical writes change nothing; invalid statuses and dates (future date, malformed date); foreign, inactive, duplicate and missing staff ids rejected; note length and escaped output; unique constraint holds under repeated writes; branch denial (another branch's admin), module denial (attendance module off), permission denial (teacher, accountant, student account, unauthenticated) on both view and save including direct requests; owner and group admin can view but not save; Branch Admin can view and save; read endpoints write nothing; writes still work during subscription grace; migration rollback and reapply on SQLite, with the grant part idempotent. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the R38-A row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs php artisan migrate --force, no frontend rebuild, and that the register screen (R38-B) is not built yet.

Do not start R38-B or R39. No payroll, devices, exports, leave automation, legacy finance changes or OTP work.
