# Codex prompt: R39-D internal printable report cards

Paste everything below the line into Codex. R39-C (PR #97) is merged. Sending this is Tahir's approval of the R39-D policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only the R39-D task. Find the brief with ls docs/tasks | grep R39-D and use that exact file name (it is docs/tasks/R39-D-report-cards.md).
If it is not on main, stop and tell me. Do not recreate it. If CalculateExamGrade.php and the results endpoint in ExamMarkController.php are not on main, stop and tell me.

Tahir approves the following on 4 Dec 2026 as the approved policy for R39-D:

## Approved policy

- **What a card is:** one student, one exam, one A4 portrait page, built from the saved marks and the R39-C calculation (CalculateExamGrade with its default scale). Single-exam only. Read-only: the route writes nothing, no audit event, no stored document.
- **One route, two modes:** a named GET route in backend/routes/admin.php scoped to the branch, in the style of the existing challan and overdue-report print routes: /branches/{school}/exams/{exam}/report-cards with required grade_id and section_id and an optional student_id. With student_id it renders that one student's card; without it, it renders one card per eligible student of that section, each starting on its own page (page-break). Cap a section print at 200 students and refuse larger sections with a clear 422 message. A student who is not in the section's eligible set (same eligibility as the marks register, evaluated today) gives 404.
- **Same numbers as the preview:** the card must show exactly what the R39-C results endpoint returns for the same exam, grade and section. Do not duplicate the grading logic. Extract the results-building code from ExamMarkController::results into a reusable service (for example App\Services\ExamResultsPreview) used by both the results endpoint and the report card, with no change in the endpoint's output. The existing R39-C tests must pass unchanged.
- **Card content:** the school (branch) name and branch code if present; exam name and session; student name, admission number, class and section, and guardian name; a subject table with maximum marks, marks, percentage, grade and pass or fail for each exam subject of that grade; the overall total and total maximum, percentage, grade and result (PASS, FAIL or INCOMPLETE); the grade scale and pass mark as a legend (from CalculateExamGrade::legend); the print date; and blank signature lines labelled Class teacher and Principal (no names). No rank, no attendance, no teacher remarks, no logos, no photos.
- **Absent and incomplete:** an absent subject shows "Absent" instead of a grade and counts as not passed. A subject without a saved entry shows "Not entered". If any subject is not entered, the overall shows INCOMPLETE with no overall percentage, grade or pass/fail, and the card lists the missing subjects; provisional totals may appear clearly labelled "provisional".
- **Provisional label:** every card carries a clear, print-visible banner "PROVISIONAL, NOT RELEASED" (top of the page and repeated in the footer; a light diagonal watermark is optional and must stay print-safe). Release (R39-E) does not exist yet. Put the banner behind a single clearly named constant or variable so R39-E can switch it off for released exams.
- **Who can print:** exactly the users who can view marks: an active user who is not a student account, holds exam_marks.view in that branch, with the exams module enabled for the branch. Use active-branch membership only (activeSchools()), with no super-admin bypass, as the other exam permissions do. Branch Admins, owners, group admins and teachers can print; accountants, student accounts and unauthenticated users cannot. No new permission, no migration, no config.
- **Archived exams:** can still be printed (read-only), with the same provisional banner.
- **Delivery:** none. No public URLs, no email, no student or guardian access, no PDF generation in code, no batch export. The browser's print or save-as-PDF is the output.
- **Print layout:** A4 portrait with @page and print CSS, no JavaScript, same print conventions as the R37-A challan and R37-D overdue report views. All data is escaped by Blade. UTF-8 names (including Urdu) must not break the layout.
- **UI (ExamMarks.jsx):** in the marks register add a "Report card" link per student row and a "Print section" button above the table, both opening the route in a new tab (target _blank, rel noopener noreferrer), shown to both manage and view users once grade, section and subject are chosen. Add a short note that report cards use saved marks only. Do not duplicate grading logic in JavaScript. Keep the phone layout usable.
- **Out of scope:** release and locking (R39-E), student or guardian access (R39-F, G1, G2), combining exams or terms, rankings, remarks, logos, configurable scales, PDF files, exports, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- backend/routes/admin.php: only the one new named route and its controller import
- backend/app/Http/Controllers/ExamReportCardController.php (new)
- backend/resources/views/admin/exam-report-card.blade.php (new)
- backend/app/Services/ExamResultsPreview.php (new, extracted results builder)
- backend/app/Http/Controllers/Api/ExamMarkController.php: only to call the extracted service from results(), with no behaviour change
- backend/resources/js/pages/Admin/branch/ExamMarks.jsx
- backend/tests/Feature/ExamReportCardTest.php (new)
- docs/PROGRESS.md, docs/DECISIONS.md and the R39-D brief (update Status to Approved and replace the "Proposed" lines with this policy)
Not approved without asking me: any migration, config, package, other controller, other route file or other UI file. If you need one, stop and ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use the V4ChallanController, the overdue report print view and ExamMarkController as patterns. Use grep -n and sed ranges.
2. Branch from current main: r39/report-cards.
3. Test first (feature tests asserting the rendered HTML). Failing tests for: a single card shows the correct school, exam, student, class, section, guardian, subject rows, totals, percentage, grade and result, and they equal the results endpoint for the same input; the section print renders one card per eligible student, in order, each with a page break, and a section over 200 students is refused with 422; a student outside the section's eligible set, a student from another section and a foreign exam or branch give 404 or 403 as appropriate; the legend matches CalculateExamGrade::legend; the provisional banner appears on every card; an absent subject shows "Absent" and the overall is not a pass; a not-entered subject gives INCOMPLETE with no overall grade and lists the missing subjects; all-passed, one-failed-subject-with-high-total and all-absent cases; HTML in student, guardian, exam and branch names is escaped; an archived exam prints; the route writes nothing (row counts and audit events unchanged); denial for another branch's user, exams module off, no exam_marks.view (accountant, student account) and unauthenticated users; allowed for Branch Admin, owner, group admin and teacher; the results endpoint output is unchanged by the extraction (the existing ExamGradingTest passes without edits). One commit per behaviour.
4. Build the UI links. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test with synthetic data: open a register, open one report card and the section print, check the A4 print preview and page breaks, check a name with Urdu characters, and check a phone-width register. If not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above and record the decisions in docs/DECISIONS.md (card content, provisional banner until R39-E, section print cap, who can print).
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs a frontend rebuild and no migration, that cards are always provisional until R39-E, and that the scale and pass mark are placeholders.

Do not start R39-E, R42 or the timetable. No OTP work.
