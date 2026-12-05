# Codex prompt: R39-B exam marks entry

Paste everything below the line into Codex. R39-A (API PR #92 and screen PR #93) is merged. docs/tasks/R39-B-exam-marks-entry.md is on main. Sending this is Tahir's approval of the R39-B policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R39-B-exam-marks-entry.md (confirm the exact name with ls docs/tasks | grep R39-B).
If it is not on main, stop and tell me. Do not recreate it. If ExamController.php and ExamSetup.jsx are not on main, stop and tell me.

Tahir approves the following on 3 Dec 2026 as the approved policy for R39-B:

## Approved policy

- **Three states per student per exam subject:** not entered (no record), absent (a record with no marks), scored (a record with marks). Absent is not zero. Record in docs/DECISIONS.md that R39-C decides how absent counts toward totals and grades.
- **Marks values:** 0 up to that exam subject's max_marks, with at most 2 decimal places, stored as decimal(6,2). Marks above the maximum, negative, or with more than 2 decimals are rejected with 422. A record cannot be both absent and scored.
- **Who enters:** Branch Admin only, through a new permission exam_marks.manage, granted to the admin and school_admin built-in roles. Teachers do not enter marks in this task (assigned-teacher entry will follow teacher assignments, R42).
- **Who views:** Branch Admins, owners, group admins and teachers, through a new permission exam_marks.view, granted to the admin, school_admin, owner, group_admin and teacher built-in roles. Accountants, group accountants, group viewers and student accounts get neither permission and no access.
- **Owners and group admins are view-only:** exclude exam_marks.manage in User::ownerPermissions(), exactly as done for exams.manage and staff_attendance.manage. Add exam_marks.view to the teacher default list in SchoolRoles.php. Keep the middleware super-admin handling consistent with exams.
- **Module:** reuse the existing exams module. No new module and no plan_modules change. During subscription grace marks entry is read-only like the rest of exams (do not add it to the grace-writable list). Archived exams reject marks entry.
- **Which students appear:** students with an enrollment in the exam's session, in the selected grade and section, where the exam covers that grade, enrolled_on is on or before today, and ended_on is null or on or after today (the same date logic as AttendanceController::eligibleEnrollments, evaluated at today). The session is matched to enrollments through academic_year; confirm how the attendance screen maps a session to academic_year and use the same mapping. If the mapping is unclear, stop and ask me. Students who later leave disappear from the register but keep their saved marks.
- **Register:** one exam, one section and one subject at a time. GET returns the exam subject (grade, subject, max_marks), the eligible students (id, admission number, name, enrollment id) and each student's saved state (marks, absent or not entered, last updated time). PUT saves the whole register in one transaction: one row per eligible student with marks, absent, or blank (not entered). The submitted student set must equal the eligible set exactly (reject missing, extra, foreign and duplicate ids with 422), so a stale register cannot overwrite students who changed. A blank row clears that student's record. Partial completion is allowed. Lock the exam, exam subject and relevant rows for update inside the transaction.
- **Corrections:** overwrite before release. Store marked_by_user_id (last editor) and timestamps, and update them only for records that actually change, as the staff attendance register does. No history table in this task.
- **Reject:** a grade, section or subject that is not part of the exam, a subject not configured for that grade in the exam, a section not assigned to the grade in this branch, an archived exam, and any foreign exam, enrollment, student or school reference.
- **Changing exam setup after marks exist (changes to the merged R39-A exam API, approved):**
  - Update subject rows in place by (grade_id, subject_id): update max_marks on existing rows, insert new rows, and delete a row only when it has no marks. Do not delete and recreate rows that have marks.
  - Reject lowering a max_marks below the highest saved mark of that exam subject (422).
  - Reject removing a subject that has any marks (409 with a clear message: clear the marks or archive the exam).
  - Reject deleting an exam that has any marks (409 with a clear message; archive instead).
  - Keep the existing R39-A tests and assertions exact; add tests for these rules.
- **UI:** an "Enter marks" button (managers) or "View marks" button (viewers) on each exam in ExamSetup.jsx, opening a marks register in a new ExamMarks.jsx. Pickers for grade (the exam's grades), section (the grade's sections) and subject (the exam's subjects for that grade). A student table (admission number, name, marks input, Absent checkbox, row status), the maximum marks shown, counts of entered, absent and not entered, an unsaved-changes indicator, validation as the user types and server errors mapped to the right row, a Save button disabled while saving or when nothing changed, and a refresh from the API after saving. The Absent checkbox disables and clears the marks input. Numeric inputs allow 2 decimals. The layout must work on a phone. Viewers see the same table with no inputs and no Save. Render all text as React text, never HTML. Use only the new endpoints and existing endpoints; if the sections or students you need are not available, stop and ask me.
- **Capability prop:** add an examMarks prop to the operations screen in the $accessPage closure of backend/routes/admin.php, computed exactly like examSetup: 'manage' with exam_marks.manage, else 'view' with exam_marks.view, else null; null for platform users, other screens, no branch, or the exams module disabled. Pass it through BranchWorkspace.jsx to ExamSetup.jsx.
- **Out of scope:** grades and grading scale, totals and ranking, report cards, result release and locking, student or guardian visibility, teacher entry, teacher assignments, imports and exports of marks, a history table, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

The R39-B Touch list: backend/routes/api.php, backend/app/Http/Controllers/Api/ExamMarkController.php, backend/app/Models/ExamMark.php, one migration named like create_exam_marks_and_register_access dated after the latest existing migration, backend/resources/js/pages/Admin/branch/ExamSetup.jsx, backend/resources/js/pages/Admin/branch/ExamMarks.jsx, backend/tests/Feature/ExamMarksTest.php, docs/PROGRESS.md and docs/DECISIONS.md. Plus these:

- The migration creates exam_marks (school_id, exam_subject_id, student_id, enrollment_id, marks decimal(6,2) nullable, is_absent boolean default false, marked_by_user_id, timestamps; unique on (exam_subject_id, student_id); composite foreign keys to the same branch's exam_subject, student and enrollment where the existing tables allow it, restrictOnDelete so marks are never silently cascaded away). It may add a unique index on exam_subjects (school_id, id) if needed for the composite foreign key, and nothing else on existing tables. It also registers exam_marks.view and exam_marks.manage and grants them to the built-in roles above in all existing branches, idempotently. Reversible. Do not change any other role, permission or data.
- backend/app/Http/Controllers/Api/ExamController.php, backend/app/Models/Exam.php, backend/app/Models/ExamSubject.php and backend/tests/Feature/ExamSetupTest.php: only for the in-place subject update, the max_marks guard, the subject-removal guard and the delete guard described above.
- backend/app/Models/User.php: only add 'exam_marks.manage' to the ownerPermissions() exclusion and extend the existing exams module view-or-manage exception to accept exam_marks.view as well as exams.view if needed. Nothing else.
- backend/app/Services/SchoolRoles.php: only add 'exam_marks.view' to the teacher default list.
- backend/app/Http/Middleware/RequireSchoolPermission.php: only the permission mapping for the new permissions, consistent with exams.
- backend/routes/admin.php: only the examMarks prop described above.
- backend/resources/js/pages/Admin/BranchWorkspace.jsx: only to pass the prop.
- Existing tests with exact assertions on role permission sets, Operations modules or workspace props (for example AdminDashboardTest, BranchNoticeTest, StaffAttendance tests, ExamSetupWorkspaceTest): update only the exact assertions that change. Keep them exact (no loosening, no deletion, no skips) and say which you changed.
- docs/tasks/R39-B-exam-marks-entry.md (update Status to Approved and replace the "Proposed" lines with this policy).

Not approved without asking me: any other migration, config, package, route file, controller or UI file. If you need one, stop and ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges. Use R38-A (staff attendance) and the attendance register as patterns.
2. Branch from current main: r39/exam-marks-entry.
3. Test first. Failing tests for: saving a full register (scored, absent, blank mix) and reloading it; marks bounds (0, max, max plus 0.01, negative, 3 decimals, non-numeric); absent with marks rejected; blank clears an existing record; identical retry changes nothing and keeps the last editor and timestamp; a real correction updates them; submitted student set must equal the eligible set (missing, extra, foreign, duplicate); eligibility by session, grade, section, enrolled_on today and ended_on; a student who left keeps saved marks but is not listed; subject or grade not in the exam, section not in the grade, archived exam, foreign exam, foreign enrollment all rejected; the exam API rules (in-place update keeps existing mark rows and their ids, lowering max below a saved mark rejected, removing a subject with marks rejected, deleting an exam with marks rejected, and the old behaviour still works with no marks); read endpoints write nothing; branch denial, exams module off, permission denial (accountant, student account, unauthenticated) on read and write including direct requests; teacher, owner and group admin can read but not save (403); Branch Admin can read and save; an owner who also holds a Branch Admin role can save; the owner permission set is exactly the previous set minus exam_marks.manage; a branch provisioned after the change gives the teacher role exam_marks.view; the workspace examMarks prop per role and unchanged other props; writes refused during subscription grace; migration rollback and reapply on SQLite and idempotent grants. One commit per behaviour.
4. Build the screen. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test: a Branch Admin opens a register, enters marks and one absent, sees a validation error for a mark above the maximum without losing input, saves, reloads and sees the values; an owner sees read-only mode; a narrow viewport works. If not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. If the change will exceed about 500 changed lines, stop after the first coherent part (migration, models, marks API, exam API guards and tests), push, and report so the screen can be a second PR.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the R39-B row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs php artisan migrate --force and a frontend rebuild, and that teacher entry waits for R42.

Do not start R39-C, R42 or the timetable. No OTP work.
