# Codex prompt: R42 teacher assignments, part 1 (data, API, permissions)

Paste everything below the line into Codex. This is a new task with no brief file yet; you create the brief as part of the work. Sending this is Tahir's approval of the policy and file list. This run is part 1 only: no screen.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the following task on 5 Dec 2026.

## Goal

Record which staff member teaches which subject in which class section for an academic session, and who the class teacher is. Nothing in the system knows this today. It prepares marks entry by assigned teachers and the timetable. No behaviour of any existing feature changes.

## Important structure note

In this app a section is only a title shared across grades; a class section is the pair (grade, section) stored in grade_section, and a grade's subjects are in grade_subject. So an assignment is for (session, grade, section, subject), not for a section alone. Enforce valid combinations in the database with composite foreign keys to grade_section and grade_subject where practical.

## Approved policy

- **Subject assignment:** one row per (school, session, grade, section, subject) with the assigned staff member. Unique on (school_id, school_session_id, grade_id, section_id, subject_id): a subject in a class section has at most one teacher per session. A staff member may teach many class sections and subjects.
- **Class teacher:** a separate table with one optional class teacher per (school, session, grade, section). A staff member may be class teacher of more than one class section. A class teacher does not need to teach a subject there.
- **Valid references:** the session, grade, section, subject and staff must belong to the branch. The (grade, section) pair must exist in grade_section and the subject must be linked to that grade in grade_subject. Staff must be active (status active and not soft-deleted). The grade and section must be active and the session must be active. A new or changed assignment to an inactive staff member is rejected (422). An existing assignment whose staff member later becomes inactive stays unchanged and is flagged in API responses (staff_status), not removed. Do not require any particular designation.
- **API (TeachingAssignmentController):**
  - GET /schools/{school}/teaching-assignments with session_id, grade_id and section_id: returns the class section's subjects (id, title) each with its assigned staff (id, staff number, full name, status) or null, the class teacher (same fields) or null, and teachers: the branch's active staff (id, staff number, full name, designation title) for choosing. Also support GET with staff_id and session_id (no grade or section) returning that staff member's assignments (grade, section, subject titles and whether they are class teacher), read-only, for later use.
  - PUT /schools/{school}/teaching-assignments for one class section: body session_id, grade_id, section_id, assignments (a list of subject_id with staff_id or null) and an optional class_teacher_staff_id (null clears it; absent means untouched). Only the submitted subjects change; null clears that subject's assignment; omitted subjects are untouched. Everything in one transaction with the needed row locks. Reject duplicates, foreign ids, a subject not in the grade, a (grade, section) pair that does not exist, inactive grade, section, session or new staff, and an empty submission, with 422 and field-level messages. A request that changes nothing writes nothing.
  - Both read and write enforce branch membership, module enablement and the permission on the server for every route, including direct requests. No hard delete endpoint.
- **Permissions:** new permissions teaching.view and teaching.manage. teaching.manage: Branch Admin only (admin and school_admin built-in roles). teaching.view: admin, school_admin, owner, group_admin. Teachers, accountants, group accountants, group viewers and student accounts get neither, and no access (a teacher self-view is deferred). Exclude teaching.manage in User::ownerPermissions() exactly like exams.manage, so owners and group admins are view-only. Keep the middleware super-admin handling consistent with the other exam and staff attendance permissions.
- **Module:** the existing academics module. No new module and no plan change. During subscription grace, writes are refused like the rest of academics (do not add anything to the grace-writable list).
- **Changes over time:** assignments can be changed mid-session. There is no history table and no audit entry in this task (record this under Risks). Copying assignments to a new session is a later task.
- **Out of scope:** the screen (part 2), restricting teacher attendance or marks entry to assigned teachers, workload limits, substitutes, the timetable, audit entries, copy-forward between sessions, teacher self-view, exports, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- One migration named like create_teaching_assignments_and_register_access dated after the latest existing migration: it creates teaching_assignments and class_teacher_assignments (restrictOnDelete foreign keys, composite where the existing tables allow it, the unique indexes above, timestamps), registers teaching.view and teaching.manage and grants them to the built-in roles above in all existing branches (idempotent, reversible, no other role or data changed). It may add a unique index on school_sessions (school_id, id) only if needed for a composite foreign key and the exam migrations did not already add it; check first.
- backend/app/Models/TeachingAssignment.php and backend/app/Models/ClassTeacherAssignment.php
- backend/app/Http/Controllers/Api/TeachingAssignmentController.php
- backend/routes/api.php (the new routes only)
- backend/app/Http/Middleware/RequireSchoolPermission.php (only the mapping for the new routes and permissions)
- backend/app/Models/User.php: only add 'teaching.manage' to the ownerPermissions() exclusion with a short comment
- backend/app/Services/SchoolRoles.php: only if the admin role does not already inherit all assignable permissions for new branches (confirm and say which); do not add teaching permissions to any other role
- backend/tests/Feature/TeachingAssignmentsTest.php (new)
- Existing tests with exact assertions on role permission sets (for example AdminDashboardTest, ExamSetupTest, StaffAttendance tests): update only the exact assertions that change; keep them exact (no loosening, no deletion, no skips) and say which you changed
- docs/tasks/R42-teacher-assignments.md (new brief recording this approved policy, Status "Approved by Tahir", with part 2 listed as the screen), docs/PROGRESS.md and docs/DECISIONS.md
If you need any other file, a package, a config or a UI file, stop and ask me.

## Do this

1. Read only the academic structure and staff migrations, the grade, section and subject controllers, StaffAttendanceController and ExamController as patterns, and the files above. Use grep -n and sed ranges.
2. Branch from current main: r42/teacher-assignments.
3. Test first (synthetic data only). Failing tests for: a valid full save for a class section creates subject assignments and a class teacher and reads back correctly; only submitted subjects change, null clears, omitted subjects stay; a repeated identical save changes nothing and keeps timestamps; a subject not linked to the grade, a (grade, section) pair not in grade_section, a foreign grade, section, subject, session or staff, an inactive grade, section or session, an inactive or soft-deleted staff member as a new or changed assignment, duplicate subject rows and an empty submission are rejected with 422 and nothing is written; an existing assignment to a staff member who later becomes inactive stays and is reported with staff_status inactive; the unique constraint holds (two teachers cannot be assigned to the same subject in the same class section and session) and a staff member can teach many; one class teacher per class section, the same staff member can be class teacher of two class sections; the by-teacher read endpoint returns the right assignments and nothing for another branch's staff; the GET response lists only active staff as choices; read endpoints write nothing; branch denial (another branch's admin), academics module off, permission denial (teacher, accountant, student account, unauthenticated) on read and write including direct requests; owner and group admin can read but not write (403); Branch Admin can read and write; an owner who also holds a Branch Admin role can write; the owner permission set is exactly the previous set minus teaching.manage; a branch provisioned after the change gives the admin role both permissions and the teacher role neither; writes are refused during subscription grace; migration rollback and reapply on SQLite and idempotent grants. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no (no UI in this part). Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. If the change will exceed about 500 changed lines, stop after the first coherent part (migration, models, subject assignment API, permissions, tests), push, and report so the class teacher and by-teacher parts can follow.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the docs as above and record the decisions in docs/DECISIONS.md (assignment unit, one teacher per subject per class section per session, class teacher rules, inactive staff handling, who may manage and view, no audit or history yet).
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs php artisan migrate --force and no frontend rebuild, that there is no screen yet (part 2), that assignment changes are not audited, and that nothing else uses assignments yet.

Do not start the screen, marks entry by teachers, the timetable or any other task. No OTP work.
