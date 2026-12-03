# R39-C · Exam grading preview

Status: Approved by Tahir. Merged in PR #97. Depends on R39-B. Frontend build: yes. Estimated implementation: 200–370 changed lines.

## Goal
Compute a consistent examiner preview of grades from stored marks.

## Approved policy
Enforce branch membership, module access and approved permissions on the server. Use synthetic test records.
- Preview saved subject marks and the overall exam using total marks over total maximum. Each subject must pass for the exam to pass.
- The pilot scale is A+ at 90%, A at 80%, B at 70%, C at 60%, D at 50%, E at 40%, and F below 40%. The 40% pass mark and scale are placeholders. Branch configuration is deferred.
- Round percentages half-up to two decimals using integer arithmetic before assigning grades and pass status.
- Absence counts as zero with its maximum included and fails the subject. Unentered marks are excluded and make the overall result incomplete and provisional.
- Use the marks view permission for the register preview and the read-only results endpoint, including archived exam results. The register labels grades as examiner previews and shows the scale and pass mark.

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
