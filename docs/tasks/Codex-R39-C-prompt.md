# Codex prompt: R39-C exam grading preview

Paste everything below the line into Codex. R39-B (PRs #95 and #96) is merged. Sending this is Tahir's approval of the R39-C policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only the R39-C task. Find the brief with ls docs/tasks | grep R39-C and use that exact file name (it is docs/tasks/R39-C-exam-grading.md).
If it is not on main, stop and tell me. Do not recreate it. If ExamMarkController.php and ExamMarks.jsx are not on main, stop and tell me.

Tahir approves the following on 4 Dec 2026 as the approved policy for R39-C:

## Approved policy

- **What gets graded:** each subject: percentage = marks divided by the subject's max_marks, times 100. Each student's exam overall: total marks over total maximum, as a percentage. No ranking, no positions, no weighting, no combining of exams. Subjects count in proportion to their maximum marks.
- **Default scale (placeholder to confirm with the pilot school, built in as data so it can be swapped later):** A+ 90 to 100, A 80 to under 90, B 70 to under 80, C 60 to under 70, D 50 to under 60, E 40 to under 50, F under 40. Each band includes its lower boundary. Pass mark 40 percent. Keep the scale and the pass mark in one place in the service as a constant that the calculation takes as a parameter, with the default used when none is given. Do not add a migration, a config file, a setting or any per-branch configuration (configurable scales are a separate later brief).
- **Subject pass rule:** a subject passes at 40 percent or above. The student passes the exam only if every subject passes.
- **Rounding:** the percentage is rounded half-up to 2 decimals and the grade and pass decision come from that rounded figure, so what the teacher sees decides the grade. Use integer arithmetic (hundredths of a mark, hundredths of a percent), not floats. Example: 179.99 out of 200 is 89.995 percent, which rounds to 90.00 and grades A+.
- **Absent:** counts as 0 marks in the totals with its maximum included. The subject state is absent, it has no grade (displayed "Absent"), and the subject is not passed. A student with any absent subject cannot pass the exam.
- **Not entered:** never treated as zero. The subject state is not_entered and it is excluded from totals. If any subject is not entered the student's overall status is incomplete: return provisional totals of the entered and absent subjects, clearly flagged provisional, and no overall percentage, grade or pass/fail.
- **Overall result when complete:** total marks, total maximum, percentage (half-up, 2 decimals), grade from that percentage, and result pass or fail (fail if any subject is not passed, even when the overall percentage is high).
- **Who sees it:** everyone who can view marks (exam_marks.view). No new permission, no new role grant. Reuse the existing route and permission patterns.
- **Labelling:** every grade view says "Examiner preview, not released" and shows the scale and pass mark as a legend. Nothing is published or released in this task.
- **Register API (ExamMarkController index):** keep every existing field exactly as it is and add, per student, state (scored, absent, not_entered), percentage (string with 2 decimals or null), grade (or null), and passed (bool or null); and add to data a scale legend (bands and pass_percent) and a preview flag. Compute only from saved marks.
- **Results endpoint:** add GET /schools/{school}/exams/{exam}/results with grade_id and section_id. It returns, for the same eligible students as the marks register (same eligibility rules, evaluated today), each student's id, admission number, name, a subjects list (subject id, name, max_marks, marks, state, percentage, grade, passed) covering every subject the exam has for that grade, and the overall result described above, plus the scale legend. It is read-only, requires exam_marks.view, and works for archived exams too (read-only; include an archived flag). Reject unknown grades, sections not in the grade, foreign exams and foreign branches with the same status codes the marks register uses. It writes nothing. This endpoint is the base for the report cards (R39-D); no UI is built for it in this task.
- **UI (ExamMarks.jsx):** add a Grade column to the register table that shows the server-calculated percentage and grade for saved values (or "Absent", or a dash), and the legend with the "Examiner preview, not released" label. Do not duplicate the grading logic in JavaScript: unsaved edits show a dash until saved, and the column refreshes after a save. Viewers see the same column. The layout stays usable on a phone. Render all text as React text, never HTML.
- **Out of scope:** configurable grade scales, per-branch settings, release and locking (R39-E), report cards (R39-D), student or guardian visibility, ranking, weighting, term combining, exports, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- backend/app/Services/CalculateExamGrade.php (new, pure calculation, no database access)
- backend/app/Http/Controllers/Api/ExamMarkController.php
- backend/routes/api.php (one new route only)
- backend/app/Http/Middleware/RequireSchoolPermission.php (only if the new route needs the exam_marks.view mapping, consistent with the marks routes)
- backend/resources/js/pages/Admin/branch/ExamMarks.jsx
- backend/tests/Feature/ExamGradingTest.php (new)
- backend/tests/Feature/ExamMarksTest.php: only if an existing assertion on the exact register JSON shape needs the new fields; keep it exact (no loosening, no deletion, no skips) and say which assertions changed
- docs/PROGRESS.md, docs/DECISIONS.md and the R39-C brief (update Status to Approved and replace the "Proposed" lines with this policy)
Not approved without asking me: any migration, config, package, other controller, other route file or other UI file. If you need one, stop and ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r39/exam-grading-preview.
3. Test first. Failing tests, in ExamGradingTest.php, for:
   - every band boundary at exactly the threshold and one hundredth below (90.00 is A+ and 89.99 is A; 80, 70, 60, 50, 40 likewise), and 100 and 0;
   - the pass boundary (40.00 passes, 39.99 fails);
   - half-up rounding using integer arithmetic (for example 1 of 3 is 33.33, 2 of 3 is 66.67, 179.99 of 200 is 89.995 and rounds to 90.00 and grades A+, 39.995 percent rounds to 40.00 and passes);
   - two-decimal marks and maximums from 1 to 1,000;
   - absent counts as 0 with its maximum in the totals, has no grade, and fails the exam;
   - not entered is excluded from totals, makes the overall incomplete, and gives provisional totals and no overall grade;
   - a student with a high overall percentage but one failed subject has a failing result;
   - all subjects absent, a single subject, and a grade whose exam subjects have partial entry;
   - the register API keeps its old fields and adds the new ones, and the legend matches the service constants;
   - the results endpoint: same students as the register, every exam subject for the grade included, correct overall results, works for an archived exam, rejects an unknown grade, a section not in the grade and a foreign exam, and writes nothing (row counts unchanged);
   - access: branch denial, exams module off, no permission (accountant, student account, unauthenticated), including direct requests; teacher, owner, group admin and Branch Admin can read it;
   - no migration is added and no config or setting is introduced.
   One commit per behaviour.
4. Build the UI. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test with synthetic data: open a register, see percentage and grade for saved rows, an absent row shown as "Absent", the legend and label, and the refresh after saving; a phone-width viewport. If not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above and record the decisions in docs/DECISIONS.md (scale and pass mark are placeholders to confirm; rounding rule; absent and not-entered rules; no configuration yet).
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs a frontend rebuild and no migration, and that the scale and pass mark are placeholders.

Do not start R39-D, R39-E, R42 or the timetable. No OTP work.
