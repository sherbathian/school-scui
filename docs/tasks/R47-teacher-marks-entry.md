# R47 · Teacher marks entry

Status: Approved by Tahir. Merged in PR #123.

Frontend build: yes.

## Goal

Let a teacher enter marks for an exam subject only when R42 assigns that teacher to the matching branch, academic session, grade and section. Branch Admins keep full marks access and control result release.

## Policy

- Require an active teacher membership in the branch, an active staff record linked to the signed-in account, the existing `exam_marks.view` permission, and enabled Exams and Academic setup modules. Keep `exam_marks.manage` reserved for Branch Admins. Teacher write access is conditional on the assignment, and remains subject to the Exams module's write rules.
- Authorize the exact subject assignment on every register read and save. A class-teacher appointment alone does not grant subject marks access. Recheck and lock the assignment within the save transaction so concurrent reassignment cannot leave a stale register writable.
- Show only assigned register choices to teachers. Hide whole-section previews and print actions from this teacher workflow, and enforce the same restriction for direct teacher requests to those endpoints. Preserve the established access of other roles.
- Reuse the marks register, score and absence validation, enrollment checks, and archive and release locks. Teachers cannot set up, release, or withdraw exams.

## Read

`AGENTS.md`, `backend/app/Models/TeachingAssignment.php`, `backend/app/Models/Staff.php`, `backend/app/Http/Controllers/Api/TeachingAssignmentController.php`, and the files below.

## Touch

- `backend/app/Http/Middleware/RequireSchoolPermission.php`
- `backend/app/Http/Controllers/Api/ExamMarkController.php`
- `backend/app/Http/Controllers/ExamReportCardController.php`
- `backend/app/Services/TeacherExamMarkAccess.php` (new)
- `backend/routes/admin.php`
- `backend/resources/js/pages/Admin/branch/ExamSetup.jsx`
- `backend/resources/js/pages/Admin/branch/ExamMarks.jsx`
- `backend/tests/Feature/TeacherExamMarksTest.php` (new) and `backend/tests/Feature/ExamMarksWorkspaceTest.php`
- Teacher-specific assertions in `backend/tests/Feature/ExamMarksTest.php`, `ExamGradingTest.php`, `ExamReportCardTest.php`, and `ExamResultReleaseTest.php` (approved follow-up).
- This task brief, `docs/PROGRESS.md`, and `docs/DECISIONS.md`

## Tests first

Cover an assigned teacher reading and saving marks and absence for their register, denial for a different branch, session, grade, section or subject, and denial for class-teacher-only assignments. Cover an inactive or unlinked staff record, disabled modules, reassignment between load and save, and unchanged marks after a rejected request. Verify released and archived registers stay locked, direct preview and print requests cannot expose unassigned records, and Branch Admins retain entry and release access. Run the full SQLite suite once before pushing, the new tests on disposable MySQL if available, and the frontend build.

## Out of scope

Staff or teacher account provisioning, timetable changes, new permission grants, migrations, and finance changes.
