# Codex prompt: R39-E audited result release

Paste everything below the line into Codex. R39-D (PR #99) is merged. Sending this is Tahir's approval of the R39-E policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only the R39-E task. Find the brief with ls docs/tasks | grep R39-E and use that exact file name (it is docs/tasks/R39-E-release-results.md).
If it is not on main, stop and tell me. Do not recreate it. If ExamResultsPreview.php and ExamReportCardController.php are not on main, stop and tell me.

Tahir approves the following on 4 Dec 2026 as the approved policy for R39-E:

## Approved policy

- **Who releases:** Branch Admin only, through a new permission exam_results.release, granted to the admin and school_admin built-in roles. Exclude it for owners and group admins in User::ownerPermissions() with the same one-line pattern used for exams.manage and exam_marks.manage. Everyone who holds exam_marks.view can see the release status. Teachers, accountants and student accounts cannot release or withdraw.
- **What is released:** one exam, one section (within one grade the exam covers) at a time: the unit is (exam, grade, section).
- **Completeness check:** a release is refused (409) unless the section has at least one eligible student (the same eligibility as the marks register, evaluated inside the transaction) and every eligible student has every exam subject of that grade entered, either scored or absent. Any not-entered subject blocks the release. The error includes the number of missing entries. Archived exams cannot be released.
- **Locking:** while a release is active for a section:
  - marks register writes (ExamMarkController update) that would create, change or delete a mark for any student recorded in an active release of the same exam are refused with 409 and a clear message ("Released results are locked. Withdraw the release to correct marks."). Because a student can move sections, check the student against the released student ids (stored in the release record), not only the selected section;
  - exam setup changes that could alter released results are refused with 409: changing max_marks of, or removing, an exam subject of a grade that has an active release (the existing guards for marks stay as they are).
- **Release record (append-only):** a new table exam_result_releases: id, school_id, exam_id, grade_id, section_id, version (small unsigned integer, starting at 1 and increasing per exam, grade and section), released_at, released_by_user_id, withdrawn_at (nullable), withdrawn_by_user_id (nullable), withdraw_reason (nullable, up to 500 characters), results_hash (SHA-256 of a canonical JSON of the released results, built from the shared ExamResultsPreview), student_ids (JSON list of student ids included), student_count, subject_count, scale (JSON snapshot of the grading scale and pass mark in force), timestamps. Rows are never deleted or edited except to set the three withdrawal fields. Active means withdrawn_at is null. At most one active row per (exam, grade, section): enforce under a row lock on the exam inside a transaction and cover it with tests. Use restrictOnDelete foreign keys, composite with school_id where the existing tables allow it.
- **Corrections:** a Branch Admin may withdraw an active release with a mandatory written reason (10 to 500 characters). Withdrawal unlocks the section. After corrections, a new release creates version n+1. Withdrawing when nothing is active is refused (409). Withdrawing an archived exam is refused with a message to unarchive first.
- **Idempotency:** releasing a section that already has an active release changes nothing and writes no new record and no audit event; return the existing release with 200.
- **Audit:** use BranchAuditLog. Add 'exam_results.released' and 'exam_results.withdrawn' to BranchAuditLog::ACTIONS. Record each event in the same transaction. target_id is the release id. The payload contains exam id, grade id, section id, version, student_count, subject_count and results_hash, and for withdrawal also the reason. No student names or marks in the audit payload. Update any existing test that asserts the exact ACTIONS list or the audit filter options, keeping the assertion exact.
- **Report cards:** in ExamReportCardController and its view, for a section with an active release switch the "PROVISIONAL, NOT RELEASED" banner off and show "Released on <date>, version <n>" instead. Sections without an active release keep the provisional banner exactly as now. Single-student cards follow the release state of that student's section. Do not change anything else on the card.
- **Results and register APIs:** keep every existing field. Add a release summary to the results response (null, or version and released_at). Do not add release data anywhere else.
- **Release endpoints (ExamResultReleaseController):**
  - GET /schools/{school}/exams/{exam}/release with grade_id and section_id: returns the state (not_ready, ready or released), the number of missing entries, can_release (true only if the user holds exam_results.release in this branch), the active release (version, released_at, released_by name) and the last five history rows (version, released_at, released_by name, withdrawn_at, withdrawn_by name, withdraw_reason).
  - POST /schools/{school}/exams/{exam}/release with grade_id and section_id: releases.
  - POST /schools/{school}/exams/{exam}/release/withdraw with grade_id, section_id and reason: withdraws.
  - Enforce branch membership, the exams module and the permission on every route on the server: exam_marks.view for GET, exam_results.release for the two writes. During subscription grace the writes are refused like the rest of exams (do not add anything to the grace-writable list). Another branch, a foreign exam, a grade not covered by the exam, and a section not in the grade are refused with the same status codes the marks register uses.
- **UI (ExamMarks.jsx):** a release bar above the register for the chosen grade and section showing one of: Not released, Ready to release, Incomplete (n missing entries), or Released on <date> by <name> (version n). Branch Admins (can_release) get a "Release results" button (disabled with the reason when incomplete) and, when released, a "Withdraw release" button that opens a dialog requiring the reason (10 to 500 characters, with a counter). Other roles see the status only. When the section is released the register is read-only with a clear note ("Released results are locked. Withdraw the release to correct marks."), and the Save, inputs and Absent checkboxes are disabled. After release or withdrawal, refresh the register and the status. Show server errors visibly. Render all text as React text, never HTML. Keep the phone layout usable.
- **Out of scope:** student and guardian pages (R39-F, G1, G2), notifications, public sharing, PDF files, exports, configurable scales, combining exams, a change to grading, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

The brief's Touch list: backend/routes/api.php, backend/app/Http/Controllers/Api/ExamResultReleaseController.php, backend/app/Models/ExamResultRelease.php, one migration named like create_exam_result_releases_and_register_access dated after the latest existing migration, backend/resources/js/pages/Admin/branch/ExamMarks.jsx, backend/tests/Feature/ExamResultReleaseTest.php, docs/PROGRESS.md and docs/DECISIONS.md. Plus these:

- The migration also registers exam_results.release and grants it to the admin and school_admin built-in roles in all existing branches (idempotent, reversible, no other role or data changed), following the pattern of earlier register_access migrations. Add 'exam_results.release' only to the admin default list in SchoolRoles.php if the admin role does not already inherit it for new branches (it should inherit all assignable permissions; confirm and say which).
- backend/app/Models/User.php: only add 'exam_results.release' to the ownerPermissions() exclusion.
- backend/app/Http/Middleware/RequireSchoolPermission.php: only the mapping for the new routes and permission, consistent with exams.
- backend/app/Services/BranchAuditLog.php: only the two new ACTIONS.
- backend/app/Http/Controllers/Api/ExamMarkController.php: only the lock check in update() and the release summary in results().
- backend/app/Http/Controllers/Api/ExamController.php and backend/app/Models/ExamSubject.php or Exam.php: only the setup guards described above.
- backend/app/Services/ExamResultsPreview.php: only if needed to compute the canonical results for the hash; no change in its output.
- backend/app/Http/Controllers/ExamReportCardController.php and backend/resources/views/admin/exam-report-card.blade.php: only the release banner switch.
- Existing tests with exact assertions on permission sets, role grants or audit action lists (for example AdminDashboardTest, ExamSetupTest, ExamMarksTest, ExamReportCardTest, the audit log tests): update only the exact assertions that change. Keep them exact (no loosening, no deletion, no skips) and say which you changed.
- docs/tasks/R39-E-release-results.md (update Status to Approved and replace the "Proposed" lines with this policy).
Not approved without asking me: any other migration, config, package, route file, controller or UI file. If you need one, stop and ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use R38-A, R39-B and the audit log as patterns. Use grep -n and sed ranges.
2. Branch from current main: r39/release-results.
3. Test first. Failing tests for:
   - release succeeds for a complete section and writes one record with the version, hash, counts, student ids, scale snapshot and one audit entry in the same transaction;
   - release refused (409) for a section with a not-entered subject, with an empty section, and for an archived exam;
   - absent counts as entered for completeness;
   - repeating a release changes nothing (no new record, no new audit entry, 200);
   - marks register writes for a released section are refused with 409, including a student who has moved to another section of the same exam and grade;
   - setup changes that alter released results are refused (lowering max_marks, removing a subject of a released grade), and unrelated setup changes still work;
   - withdrawal requires a reason of 10 to 500 characters, unlocks the section, records who and when, writes an audit entry with the reason, and keeps the old record;
   - a new release after withdrawal gets version 2 and a new hash if marks changed;
   - withdrawing with no active release is refused, and withdrawing an archived exam is refused;
   - the one-active-release rule holds under repeated and concurrent-style requests;
   - the report card shows the release line and no provisional banner for a released section, and keeps the banner for an unreleased section, per student;
   - the results response includes the release summary and every earlier field is unchanged;
   - the status endpoint returns state, missing count, can_release, the active release and history;
   - access: branch denial, exams module off, no permission, teacher, accountant, student account and unauthenticated users on GET and both writes including direct requests; owner and group admin can read but not release or withdraw; Branch Admin can do all; an owner who also holds a Branch Admin role can release;
   - the owner permission set is exactly the previous set minus exam_results.release;
   - writes are refused during subscription grace;
   - the audit ACTIONS list and filter options include the two new actions;
   - migration rollback and reapply on SQLite and idempotent grants.
   One commit per behaviour.
4. Build the UI. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test with synthetic data: an incomplete section shows Incomplete and a disabled Release button; a complete section releases, the register becomes read-only and the report card loses the provisional banner; withdrawing with a short reason shows the validation error; a valid withdrawal unlocks the register; a phone-width viewport; an owner sees status only. If not available, say so; do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. If the change will exceed about 500 changed lines, stop after the first coherent part (migration, model, release API, locks, audit, report card switch and tests), push, and report so the UI can be a second PR.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above and record the decisions in docs/DECISIONS.md (unit of release, completeness, locking including moved students, append-only records with hash and scale snapshot, withdrawal and re-release, audit, report card banner).
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs php artisan migrate --force and a frontend rebuild, that released results are visible to staff only until R39-F and G, and that the scale and pass mark are placeholders (a future configurable-scale feature must use the stored scale snapshot for released sections).

Do not start R39-F, R39-G1, R39-G2, R42 or the timetable. No OTP work.
