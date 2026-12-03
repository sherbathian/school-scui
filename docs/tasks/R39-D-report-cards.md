# R39-D · Internal printable report cards

Status: Approved by Tahir. Merged in PR #99. Depends on R39-C. Frontend build: yes. Estimated implementation: 240–400 changed lines.

## Goal
Render an authorized report card preview from an exam and its computed grades.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Render one A4 portrait card per eligible student from the same saved results as the exam preview. Print a student or a section of up to 200.
- Show branch and exam details, session, student and guardian, subject and overall grades, missing subjects, grade scale, print date, and blank teacher and principal signature lines.
- Require active branch access, the Exams module and marks view permission, including for archived exams. Cards remain internal and read-only.
- Display PROVISIONAL, NOT RELEASED in the header and footer until release is implemented in R39-E. Use the browser print dialog.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Services/CalculateExamGrade.php`, `backend/app/Models/ExamMark.php`, `backend/routes/admin.php`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`.

## Touch

`backend/routes/admin.php`, `backend/app/Http/Controllers/ExamReportCardController.php`, `backend/resources/views/admin/exam-report-card.blade.php`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`, `backend/tests/Feature/ExamReportCardTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Add a named printable route and link for approved internal roles. Reuse the grading calculation and scope the student, exam and branch together.

## Tests first and acceptance
Verify marks and grades match the preview, escaped user content, correct student selection, and denial for foreign branches or ungranted users.

## Out of scope
Guardian/student delivery, public URLs and batch generation. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
