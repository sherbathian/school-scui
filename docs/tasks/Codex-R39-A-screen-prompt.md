# Codex prompt: R39-A part 2, exam setup screen

Paste everything below the line into Codex. Send it only after PR #92 (exam setup API) is merged into main.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. This is part 2 of docs/tasks/R39-A-exam-setup.md: the workspace screen only. The API, migration, models, permissions and tests from PR #92 are already approved and merged; do not change them except where stated below.
If backend/app/Http/Controllers/Api/ExamController.php is not on main, stop and tell me.

Tahir approves the following on 3 Dec 2026 for this part:

## Approved policy (UI)

- **Where:** a section in Branch Operations named Exams, using the existing workspace patterns (BranchWorkspace.jsx, StaffAttendanceRegister.jsx and BranchNotices.jsx as references). Shown only to users who hold exams.view or exams.manage in a branch where the exams module is enabled. Teachers, owners and group admins are view-only. Accountants and student accounts must not see it, and the server must not send them its props.
- **Capability prop:** add one Inertia prop for the operations screen, for example examSetup, computed server-side exactly like staffAttendance: 'manage' if the user holds exams.manage in that branch, else 'view' if they hold exams.view, else null; null when the screen is not operations, for platform users, with no branch selected, or with the exams module disabled. The API remains the real enforcement.
- **Manager screen (exams.manage):** an exam list (name, session, dates, number of grades and subjects, an Archived badge) with a show-archived toggle; a create and edit form with name (max 120), session select, optional start and end dates (end not before start), a grade picker, and for each selected grade a table of that grade's linked subjects, each with a max marks input (whole number 1 to 1,000). A subject is included only when it has a valid max marks. At least one subject is required to save. Buttons: Save, Archive or Unarchive, Delete with a confirmation dialog. Show the selected branch and session clearly.
- **Viewer screen (exams.view only):** the same list and exam details read-only, with no inputs, no Save, no Archive and no Delete.
- **Errors:** show server validation and permission errors (403, 409, 422, network failure) visibly, mapped to the right field where possible, without losing the user's input. Disable Save while saving. After a successful save, archive or delete, refresh the list.
- **Safety:** render all text as React text, never as HTML. Do not call any new endpoint. If the grades, sessions and grade-subject links the form needs are not available from existing endpoints, stop and ask me.
- **Out of scope:** marks entry, pass marks, grading, report cards, release, teacher assignments, timetable, any change to the exam API behaviour, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- backend/resources/js/pages/Admin/BranchWorkspace.jsx
- backend/resources/js/pages/Admin/branch/ExamSetup.jsx (new)
- Whichever file defines the Branch Operations navigation sections, only to add the Exams entry for the academics group, gated by the enabled modules like the others
- backend/routes/admin.php, only the $accessPage closure and only to add the examSetup prop described above
- backend/tests/Feature/ExamSetupWorkspaceTest.php (new)
- backend/tests/Feature/AdminDashboardTest.php or another existing test, only if an exact workspace-props assertion changes because of the new prop; keep it exact (no loosening, no deletion, no skips) and say which you changed
- docs/PROGRESS.md and docs/DECISIONS.md, and docs/tasks/R39-A-exam-setup.md (record part 2 as done)
If you need any other file, a migration, a config or a package, stop and ask me.

## Do this

1. Read only the files you must edit and the reference components. Use grep -n and sed ranges.
2. Branch from current main: r39/exam-setup-screen.
3. Test first (PHP feature tests with Inertia assertions on the operations screen): examSetup is 'manage' for a Branch Admin, 'view' for an owner, a group admin and a teacher, and null for an accountant and a student account; null when the exams module is disabled; null for platform users; other workspace props (allowedModules, financePilotGrants, staffAttendance, academicsEnabled, operations) are exactly unchanged for each role (compare before and after for admin, owner, teacher and accountant). One commit per behaviour.
4. Build the screen. Run npm run build once. If a headless browser or Playwright is available, smoke test: a Branch Admin creates an exam with two grades and subjects, edits a max mark, archives it, shows archived, unarchives it, and deletes another; a validation error keeps the form input; an owner sees read-only controls only. If not available, say so; do not fake it. Check a narrow (mobile width) layout if a browser is available.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs a frontend rebuild and no migration.

Do not start R39-B, R42 or the timetable. No OTP work.
