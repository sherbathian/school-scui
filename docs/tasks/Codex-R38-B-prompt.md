# Codex prompt: R38-B staff attendance register screen

Paste everything below the line into Codex. R38-A (PR #89) is merged. docs/tasks/R38-B-staff-attendance-register.md is on main.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R38-B-staff-attendance-register.md (confirm the exact file name with ls docs/tasks | grep R38-B).
If it is not on main, stop and tell me. Do not recreate it. If backend/app/Http/Controllers/Api/StaffAttendanceController.php is not on main, stop and tell me.

Tahir approves the following on 3 Dec 2026 as the approved policy for R38-B:

- **Where it lives:** inside Branch Operations, under the existing attendance module, as its own "Staff attendance" section or tab next to the student attendance view, using the existing workspace patterns (BranchWorkspace.jsx, StudentRoster.jsx and StaffManagement.jsx as references). Shown only to users who hold staff_attendance.view or staff_attendance.manage in that branch, in a branch where the attendance module is enabled. Teachers, accountants and student accounts never see it, and the server must not send them its props. No User.php or SchoolRoles.php change is needed or approved.
- **View-only vs edit:** staff_attendance.manage (Branch Admin) gets the editable register. staff_attendance.view only (owners and group admins) gets the same table read-only, with no status buttons, no note editing and no save button. The server enforces this regardless of the UI.
- **Register controls:** a date picker; previous and next day buttons; a name or staff number search (client-side filter); one row per staff member showing staff number, name and four status buttons (Present, Absent, Late, Leave); a short note field per row (max 200 characters, with a counter); a "Mark all present" button that only sets unsaved values; a summary line with counts of present, absent, late, leave and unmarked; an unsaved-changes indicator; and a Save button that submits the whole register with PUT to the R38-A endpoint.
- **Date handling:** the API rejects dates after today in UTC. Default the picker to the latest allowed date (today in UTC) and set its maximum to the same, so Pakistan users are never offered a date the API will reject. Do not add a timezone setting. Report this under Risks.
- **Saving:** require every active staff member to have a status before Save is enabled, because the API requires a status for every active staff member. Unmarked rows are highlighted. After Save, reload the register from the API. Show clear success feedback, and show server validation or permission errors (403, 422, 409, network failure) visibly without losing the user's unsaved choices.
- **What each row shows after saving:** last updated time. Do not show a user name (the API returns only an id). No history view.
- **Escaping:** the R38-A API currently returns notes HTML-escaped (e()). React escapes at render, so a note like "didn't come" would display as "didn&#039;t come". Fix this in the API: follow the BranchNoticeController pattern and return the stored raw text. This is approved: edit backend/app/Http/Controllers/Api/StaffAttendanceController.php only to return the raw note, and update the one assertion in backend/tests/Feature/StaffAttendanceApiTest.php that expects the escaped value so it expects the raw value. The UI must render notes only as React text, never as HTML. Keep every other assertion exact. Add a test that a note containing <script> and an apostrophe round-trips raw through the API.
- **Out of scope:** exports, payroll, biometrics, leave balances, history, staff self-service, any change to student attendance, legacy finance changes, unrelated refactors, OTP and phone-only registration.

Approved files:
- The task's Touch list: backend/resources/js/pages/Admin/BranchWorkspace.jsx, backend/resources/js/pages/Admin/branch/StaffAttendanceRegister.jsx (new), backend/tests/Feature/StaffAttendanceWorkspaceTest.php (new), docs/PROGRESS.md, docs/DECISIONS.md.
- Whichever controller builds the BranchWorkspace props, only to add a staff attendance capability (for example staffAttendance: 'view' or 'manage' or none) computed from the existing permission checks.
- backend/app/Http/Controllers/Api/StaffAttendanceController.php and backend/tests/Feature/StaffAttendanceApiTest.php, only for the escaping fix above.
- docs/tasks/R38-B-staff-attendance-register.md (update Status to Approved and replace the "Proposed" lines with this policy).
If you need any other file, a migration, a config or a package, stop and ask me.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r38/staff-attendance-register.
3. Test first (PHP feature tests). Failing tests for: the workspace props expose the staff attendance capability as manage for a Branch Admin, view for an owner and a group admin, and nothing (key absent or null) for a teacher, an accountant and a student account; a branch with the attendance module disabled exposes nothing; another branch's user gets nothing; direct API requests still follow R38-A (owner can read, cannot save); the raw-note round trip. One commit per behaviour.
4. Build the screen. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test: load, mark all present, change one row, add a note, save, reload and see the values persist; and view-only mode shows no controls. If not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the R38-B row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs a frontend rebuild and no migration, and the UTC date rule.

Do not start R39. No OTP work.
