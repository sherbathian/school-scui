# R39-B · Exam marks entry

Status: Approved by Tahir. Backend merged in PR #95. Marks screen implemented and in review. Frontend build: yes. Estimated implementation: 340–480 changed lines.

## Goal
Let authorized users enter and correct marks for eligible students in a configured exam.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Marks are blank (no record), absent (a record without marks), or scored (0 through the configured maximum, with up to two decimal places).
- Branch Admins enter and correct marks. Teachers, organisation owners and group admins can view. Teacher entry waits for R42.
- Use the Exams module. Grace is read-only. Archived exams reject register requests.
- Select students by the exam session's academic year, grade and section, using today's inclusive enrollment dates. Departed students retain saved marks.
- Save the full eligible roster atomically. Blank rows clear records. Only changes update the editor and timestamp.
- Keep marked subject rows and their IDs. Reject removal or exam deletion while marks exist, and reject maximums below saved scores.
- The workspace provides a mobile-friendly register with read-only views, row validation and save feedback.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Http/Controllers/Api/ExamController.php`, `backend/app/Models/Exam.php`, `backend/app/Models/Enrollment.php`, `backend/resources/js/pages/Admin/branch/ExamSetup.jsx`, `backend/tests/Feature/StudentEnrollmentTest.php`.

## Touch

`backend/routes/api.php`, `backend/app/Http/Controllers/Api/ExamMarkController.php`, `backend/app/Models/ExamMark.php`, `backend/database/migrations/<dated>_create_exam_marks.php`, `backend/resources/js/pages/Admin/branch/ExamSetup.jsx`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`, `backend/tests/Feature/ExamMarksTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Store one approved marks record per eligible student and exam subject. Validate against configured maximums. Show input errors within the marks register.

## Tests first and acceptance
Test bounds, missing or absent states, retries, authorized corrections and rejection of foreign enrollment or exam references. Verify the UI saves and reloads.

## Out of scope
Grades, report generation, result release and parental visibility. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
