# R39-B · Exam marks entry

Status: Proposed, awaiting Tahir. Depends on R39-A. Frontend build: yes. Estimated implementation: 340–480 changed lines.

## Goal
Let authorized users enter and correct marks for eligible students in a configured exam.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve editors, correction rules, marks precision, absent or missing handling, and the enrollment date used to select students.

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
