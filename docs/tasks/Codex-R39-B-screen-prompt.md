# Codex prompt: R39-B part 2, marks register screen

Paste everything below the line into Codex. Send it only after PR #95 (marks API) is merged into main.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. This is part 2 of the R39-B task: the marks register screen only. Find the brief with ls docs/tasks | grep R39-B and use that exact file name (it is docs/tasks/R39-B-exam-marks.md). The marks API, migration, permissions, exam API guards and tests from PR #95 are already approved and merged; do not change them except where stated below.
If backend/app/Http/Controllers/Api/ExamMarkController.php is not on main, stop and tell me.

Tahir approves the following on 4 Dec 2026 for this part:

## Approved policy (UI)

- **Capability prop:** add one Inertia prop for the operations screen, examMarks, in the $accessPage closure of backend/routes/admin.php, computed exactly like examSetup: 'manage' if the user holds exam_marks.manage in that branch, else 'view' if they hold exam_marks.view, else null; null for platform users, other screens, no branch selected, or when the exams module is disabled. Pass it through BranchWorkspace.jsx to ExamSetup.jsx. The API stays the real enforcement.
- **Entry points:** an "Enter marks" button (examMarks = 'manage') or "View marks" button (examMarks = 'view') on each non-archived exam in the exam list in ExamSetup.jsx, opening a marks register in a new ExamMarks.jsx. Archived exams show no marks button. Accountants and student accounts see nothing (the prop is null and the server does not send the capability).
- **Pickers:** grade (only the exam's grades), section (the grade's sections in this branch), and subject (the exam's subjects for that grade). The register loads when all three are chosen. Show the exam name, session, branch, the subject's maximum marks and today's eligibility rule note ("students enrolled today").
- **Student table:** admission number, name, a marks input, an Absent checkbox, and a row status (not entered, scored, absent, changed, error). Show counts of entered, absent and not entered. The Absent checkbox disables and clears the marks input; unchecking it returns the row to not entered. Marks inputs accept up to 2 decimals (inputmode decimal), are validated as the user types against 0 to max_marks, and show the maximum. A blank row means not entered, and saving it clears the saved entry; make this visible (for example a short note under the table, and a row marked "will be cleared" when a previously saved value is blanked).
- **Saving:** the Save button submits the whole register with PUT: one record per listed student with student_id, enrollment_id, marks (number or null) and is_absent. Disable Save while saving or when nothing changed. Show an unsaved-changes indicator and warn before leaving the register or changing the pickers with unsaved changes. After a successful save, reload the register from the API and show clear success feedback. Map server errors (422 per-record messages, the "eligible students changed, reload the register" error, 403, 409, network failure) visibly to the right row or to a banner, without losing the user's unsaved input, and offer a Reload action for the stale-register error.
- **Viewer mode (examMarks = 'view'):** the same pickers and table, read-only: no inputs, no Absent checkboxes, no Save.
- **Layout and safety:** the table must be usable on a phone (a stacked or horizontally scrollable layout, with comfortable tap targets). Keep Enter or Tab moving to the next row's marks input on desktop. Render all text as React text, never HTML. Do not call any new endpoint. If the sections or grade data you need are not available from existing endpoints, stop and ask me.
- **Out of scope:** grades and grading scale, totals and ranking, report cards, result release, student or guardian visibility, teacher entry, imports and exports, any change to the marks or exam API behaviour, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- backend/resources/js/pages/Admin/branch/ExamMarks.jsx (new)
- backend/resources/js/pages/Admin/branch/ExamSetup.jsx
- backend/resources/js/pages/Admin/BranchWorkspace.jsx
- backend/routes/admin.php: only the $accessPage closure and only the examMarks prop
- backend/tests/Feature/ExamMarksWorkspaceTest.php (new)
- Existing tests with an exact workspace-props assertion (for example AdminDashboardTest, ExamSetupWorkspaceTest, StaffAttendanceWorkspaceTest): update only the exact assertions that change because of the new prop. Keep them exact (no loosening, no deletion, no skips) and say which you changed.
- docs/PROGRESS.md and docs/DECISIONS.md, and the R39-B brief (record part 2 as done).
If you need any other file, a migration, a config or a package, stop and ask me.

## Do this

1. Read only the files you must edit and the reference components (ExamSetup.jsx, StaffAttendanceRegister.jsx, the attendance register UI). Use grep -n and sed ranges.
2. Branch from current main: r39/exam-marks-screen.
3. Test first (PHP feature tests with Inertia assertions on the operations screen): examMarks is 'manage' for a Branch Admin, 'view' for an owner, a group admin and a teacher, null for an accountant and a student account; null when the exams module is disabled; null for platform users; the other workspace props (allowedModules, financePilotGrants, staffAttendance, examSetup, academicsEnabled, operations) are exactly unchanged for each role (compare before and after for admin, owner, teacher and accountant). One commit per behaviour.
4. Build the screen. Run npm run build once. If a headless browser or Playwright is available, smoke test with synthetic data: a Branch Admin opens a register, enters marks and one absent, sees a validation error for a mark above the maximum without losing input, blanks a saved row and sees it flagged, saves, reloads and sees the values; the stale-register error shows a Reload action; an owner sees read-only mode; a phone-width viewport is usable. If a browser is not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs a frontend rebuild and no migration.

Do not start R39-C, R42 or the timetable. No OTP work.
