# R39-D · Internal printable report cards

Status: Proposed, awaiting Tahir. Depends on R39-C and print content approval. Frontend build: yes. Estimated implementation: 240–400 changed lines.

## Goal
Render an authorized report card preview from an exam and its computed grades.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve fields, branding, print size, provisional labels and intended internal viewers.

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
