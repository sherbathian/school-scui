# Codex prompt: R39-A exam setup

Paste everything below the line into Codex. docs/tasks/R39-A-exam-setup.md is on main. Sending this is Tahir's approval of the R39-A policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R39-A-exam-setup.md (confirm the exact name with ls docs/tasks | grep R39-A).
If it is not on main, stop and tell me. Do not recreate it.

Tahir approves the following on 3 Dec 2026 as the approved policy for R39-A:

## Approved policy

- **What an exam is:** a named exam for one branch and one academic session, for example "Mid-Term" or "Final". Fields: name (max 120 characters, unique per branch and session), optional starts_on and ends_on dates (ends_on may not be before starts_on), archived_at (nullable), created_by_user_id. No status workflow, no weighting, no term combining.
- **Classes and subjects:** an exam covers the grades the admin selects. Store subject setup as rows in an exam_subjects table: exam, grade, subject and one max_marks value (a whole number from 1 to 1,000). Unique per (exam, grade, subject). A grade is covered when it has at least one row; do not add a separate grades table. The subject must already be linked to that grade through grade_subject, and the grade, subject and session must belong to the same branch. Enforce the link in the database where practical (a composite foreign key to grade_subject) and in validation. Section-level differences are not supported. Duplicate rows, foreign ids, an unlinked subject and an out-of-range max_marks are rejected with 422. Update replaces the whole subject set in one transaction.
- **Not in this task:** pass marks, grading scales, marks entry, report cards, release, student or guardian access. Record in docs/DECISIONS.md that marks (R39-B) will accept up to 2 decimal places.
- **Deleting:** an exam can be deleted now. Record in docs/DECISIONS.md that R39-B must block deletion once any marks exist and leave archive as the only option then. Provide archive and unarchive endpoints. Archived exams are hidden from the default list and shown with an option.
- **Who sets up:** Branch Admin only, through a new permission exams.manage, granted to the admin and school_admin built-in roles.
- **Who views:** Branch Admins, owners, group admins and teachers, through exams.view, granted to the admin, school_admin, owner, group_admin and teacher built-in roles. Accountants, group accountants, group viewers and student accounts get neither permission and no access.
- **Owners and group admins are view-only:** exclude exams.manage in User::ownerPermissions(), exactly as was done for staff_attendance.manage.
- **Module:** a new module with slug exams, name Exams, switched per branch. It defaults to ON for entitled branches (not opt-in), like notices. Pick the module_group the catalogue uses for academic modules. Add a dependency on the academics module if that slug exists, otherwise none, and report which. During subscription grace the module stays read-only (do not add it to the grace-writable list).
- **Plan entitlement:** the migration also adds the exams module to plan_modules for the plans with slugs starter, growth, standard, custom and trial when they exist (idempotent insert, no updates, no other plan changed), so branches on those plans can use it. Before doing this, check how the notices module is entitled for existing subscribed branches and report it. If exams would not be available to branches on an existing non-tier plan, do not edit that plan; say so under Risks.
- **Server enforcement:** branch membership, module enablement and the permission on every route, including direct requests. Synthetic test data only.
- **UI:** a section in Branch Operations named Exams, shown only to users who hold exams.view or exams.manage in a branch where the exams module is enabled. Managers get an exam list (name, session, dates, grade and subject counts, archived badge) and a create and edit form: name, session select, dates, a grade picker, and for each selected grade a table of that grade's linked subjects with a max marks input (a subject is included only when it has a valid max marks). Buttons: Save, Archive or Unarchive, and Delete with confirmation. View-only users see the same list and details with no form controls and no buttons. Show the selected branch and session clearly. Show server validation and permission errors visibly without losing the user's input. Render all text as React text, never HTML.
- **Out of scope:** everything in the R39-A "Out of scope" section, plus teacher assignments, timetable, exam scheduling by period, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

The R39-A Touch list: backend/routes/api.php, backend/app/Http/Controllers/Api/ExamController.php, backend/app/Models/Exam.php (and backend/app/Models/ExamSubject.php), one migration named like create_exam_setup_tables_and_register_access dated after the latest existing migration, backend/app/Http/Middleware/RequireSchoolPermission.php (only if the new permissions need mapping), backend/resources/js/pages/Admin/BranchWorkspace.jsx, backend/resources/js/pages/Admin/branch/ExamSetup.jsx, backend/tests/Feature/ExamSetupTest.php, docs/PROGRESS.md and docs/DECISIONS.md. Plus these, following the pattern of the merged notices (R36) and staff attendance (R38) work:

- backend/app/Models/User.php: only (1) add 'exams' to the module lists in schoolhouseOperationModules() for the admin, school_admin, owner, group_admin and teacher roles, and extend the existing view-or-manage exception (currently for 'notices') to include 'exams'; (2) add 'exams.manage' to the ownerPermissions() exclusion with a short comment. Nothing else in User.php.
- backend/app/Services/SchoolRoles.php: only add 'exams.view' to the teacher default list. Do not touch the admin, account or student lists.
- backend/tests/Feature/AdminDashboardTest.php and any other existing test with an exact assertion on a role's Operations modules or permission set: update only those exact assertions to include the new module or permission. Keep them exact (no loosening, no deletion, no skips), and say which tests you changed.
- docs/tasks/R39-A-exam-setup.md (update Status to Approved and replace the "Proposed" lines with this policy).

Not approved without asking me: any other migration, config, package, route file, middleware, controller or UI file. If you need one, stop and ask.

## Do this

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges. Use R36 (notices) and R38 (staff attendance) as the patterns.
2. Branch from current main: r39/exam-setup.
3. Test first. Failing tests for: valid exam creation, update (subject set replaced atomically) and archive, unarchive, delete; duplicate exam name in the same branch and session rejected, same name in another session allowed; invalid dates; max_marks 0, 1,001 and non-integer rejected; foreign grade, foreign subject, foreign session, an unlinked subject and duplicate rows rejected; a failed update leaves the old subject set untouched; read endpoints write nothing; branch denial (another branch's admin), module denial (exams module off), permission denial (accountant, student account, unauthenticated) on list, show and every write, including direct requests; teacher, owner and group admin can read but not write (403); Branch Admin can read and write; an owner who also holds a Branch Admin role in that branch can write; the exams.manage exclusion leaves the rest of the owner permission set unchanged (exact comparison); newly provisioned branches give the teacher role exams.view; the workspace shows Exams to admin, owner, group admin and teacher and not to accountant or student; during subscription grace exam writes are refused; migration rollback and reapply on SQLite and the plan_modules insert is idempotent. One commit per behaviour.
4. Build the screen. Run npm run build once (Frontend build: yes). If a headless browser or Playwright is available, smoke test create, edit and archive as a Branch Admin and the view-only mode as an owner; if not available, say so. Do not fake it.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. If the change will exceed about 500 changed lines, stop after the first coherent part (migration, models, API and tests), push, and report so we can add the screen as a second PR.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the R39-A row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md, including the 2-decimal marks decision and the delete-then-archive rule for R39-B.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, note that deployment needs php artisan migrate --force and a frontend rebuild, and report how existing branches get the exams module entitlement.

Do not start R39-B, R42 or the timetable. No OTP work.
