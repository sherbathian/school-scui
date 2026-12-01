# R39-C · Exam grading preview

Status: Proposed, awaiting Tahir. Depends on R39-B and grading scale approval. Frontend build: yes. Estimated implementation: 200–370 changed lines.

## Goal
Compute a consistent examiner preview of grades from stored marks.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
**Proposed, awaiting Tahir:** Approve scale, weighting, thresholds, rounding, pass rules, and the effect of absent or missing marks. If configurable grade scales are required, split their persistence into a separate approved brief.

## Read

`AGENTS.md`, `docs/MVP-GAP-AUDIT.md`, `backend/app/Models/ExamMark.php`, `backend/app/Http/Controllers/Api/ExamMarkController.php`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`.

## Touch

`backend/app/Services/CalculateExamGrade.php`, `backend/app/Http/Controllers/Api/ExamMarkController.php`, `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`, `backend/tests/Feature/ExamGradingTest.php`. Confirm the proposed Touch list and any additional files with Tahir before editing. Update `docs/PROGRESS.md` and `docs/DECISIONS.md`.

## Build
Implement the agreed pure calculation and use it in the examiner preview. Keep grading isolated from publication.

## Tests first and acceptance
Test all approved threshold boundaries, maximums and precision, missing marks behavior, and denied access to preview data.

## Out of scope
Configurable grade scales, public grades, release and PDF. Legacy finance changes, unrelated refactors, OTP and phone-only registration.
