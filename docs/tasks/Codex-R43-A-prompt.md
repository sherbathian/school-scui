# Codex prompt: R43-A timetable periods and school days, part 1 (data, API, permissions)

Paste everything below the line into Codex. This is a new task with no brief file yet; you create the brief as part of the work. Sending this is Tahir's approval of the R43 policy and file list. This run covers R43-A part 1 only: no screen.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the following task on 5 Dec 2026. It is the first slice of the timetable: R43-A defines a branch's periods and school days. R43-B (the class timetable editor with clash checks) and R43-C (teacher timetable and printing) come later and are NOT part of this task.

## Approved R43 design (context for all three parts)

- One set of periods per branch, shared by all classes (for example Period 1 to Period 8 and a Break), with a name, start time and end time and a break flag; a break holds no subject. Up to 12 periods. School days are configurable per branch, Monday to Saturday by default. Per-grade or per-day timings are not supported.
- Later (R43-B): a slot is one subject in one class (grade and section) on one day in one period for one academic session. The teacher comes from the R42 assignment for that class and subject, never stored on the slot. A class cannot have two subjects in one period (database unique); a teacher cannot be in two classes in the same period and day (refused with 409 naming the other class and subject); no override. A period with slots cannot be deleted; its times may change.
- Permissions: timetable.manage for Branch Admin only, timetable.view for Branch Admins, owners and group admins; a read-only "My timetable" for teachers comes in R43-C. Students and guardians have no timetable access. New module timetable. No history or audit entry in the first version. Read-only during subscription grace.

## Approved policy for R43-A part 1

- **Settings:** a table timetable_settings with one row per branch (school_id unique) holding school_days, a JSON list of ISO weekday numbers 1 to 7 (1 is Monday). With no row, the API reports the default [1,2,3,4,5,6] without creating a row. Validation: at least one day, each 1 to 7, no duplicates.
- **Periods:** a table timetable_periods: school_id, position (small unsigned integer, 1 to 12, unique per branch), name (1 to 40 characters, unique per branch), starts_at and ends_at (time), is_break (boolean), timestamps. Validation: 1 to 12 periods, at least one non-break period, start strictly before end, no overlaps between periods, and positions follow chronological order (period 1 is the earliest, and so on); positions are assigned from the submitted order and the order must already be chronological, otherwise 422. Times are HH:MM in 24-hour form.
- **API (TimetableSetupController):**
  - GET /schools/{school}/timetable/setup returns school_days (with a flag saying whether they are the default), and the periods (id, position, name, starts_at, ends_at, is_break).
  - PUT /schools/{school}/timetable/setup saves school_days and the whole period list atomically in one transaction with a row lock on the branch's timetable rows. Periods are matched by id: existing rows with an id are updated in place (so later references stay valid), rows without an id are created, and existing rows missing from the submission are deleted only if no slot uses them. Because slots do not exist yet, add the guard as a method on the TimetablePeriod model (for example inUse()) that returns false for now, a clearly named place for R43-B to complete, and test that a period reported in use cannot be removed (409 with a clear message) using a test double or a mocked method. A submission that changes nothing writes nothing. Foreign ids, duplicate ids, duplicate names and invalid values are rejected with 422 and field-level messages and nothing is written.
  - Enforce branch membership, module enablement and the permission on the server for every route, including direct requests. No hard-delete endpoint.
- **Permissions:** new timetable.view and timetable.manage. timetable.manage: admin and school_admin built-in roles only. timetable.view: admin, school_admin, owner and group_admin. Teachers, accountants, group accountants, group viewers and student accounts get neither. Exclude timetable.manage in User::ownerPermissions() exactly like exams.manage and teaching.manage, so owners and group admins are view-only. Keep the middleware super-admin handling consistent with the other exam, staff attendance and teaching permissions.
- **Module:** a new module with slug timetable and name Timetable, switched per branch, using the module group and a dependency on academics the same way the exams module is registered. Do not make it opt-in (it defaults to ON for entitled branches like exams). During subscription grace it is read-only (do not add it to the grace-writable list). The migration also adds the module to plan_modules for the plans with slugs starter, growth, standard, custom and trial when they exist (idempotent insert, no updates, no other plan changed), exactly as the exams migration did; report how branches on any other plan are affected.
- **Operations access:** extend User::schoolhouseOperationModules() only as needed so Branch Admins, owners and group admins can reach the timetable module in Branch Operations, using the same view-or-manage exception used for notices and exams. Teachers are not given it in this task.
- **Out of scope:** the screen (part 2), slots and clash checks (R43-B), teacher timetable and printing (R43-C), substitutes, workload, rooms, exam timetables, copying timetables, auto-generation, student and guardian views, notifications, audit entries, legacy finance changes, unrelated refactors, OTP and phone-only registration.

## Approved files

- One migration named like create_timetable_setup_and_register_access dated after the latest existing migration: it creates timetable_settings and timetable_periods (restrictOnDelete foreign keys to schools, the unique indexes above, timestamps), registers the timetable module and its plan_modules rows, registers timetable.view and timetable.manage and grants them to the built-in roles above in all existing branches. Idempotent grants, reversible, no other role, permission, module or data changed.
- backend/app/Models/TimetableSetting.php and backend/app/Models/TimetablePeriod.php
- backend/app/Http/Controllers/Api/TimetableSetupController.php
- backend/routes/api.php (the new routes only)
- backend/app/Http/Middleware/RequireSchoolPermission.php (only the mapping for the new routes and permissions)
- backend/app/Models/User.php: only add 'timetable.manage' to the ownerPermissions() exclusion with a short comment, and only the schoolhouseOperationModules() change described above
- backend/app/Services/SchoolRoles.php: only if the admin role does not already inherit all assignable permissions for new branches (confirm and say which); no timetable permission for any other role
- backend/tests/Feature/TimetableSetupTest.php (new)
- Existing tests with exact assertions on role permission sets or Operations modules (for example AdminDashboardTest, ExamSetupTest, TeachingAssignmentsTest, StaffAttendance tests): update only the exact assertions that change; keep them exact (no loosening, no deletion, no skips) and say which you changed
- docs/tasks/R43-A-timetable-periods.md (new brief recording this approved design and policy, Status "Approved by Tahir", listing R43-A part 2 as the screen and R43-B and R43-C as later), docs/PROGRESS.md and docs/DECISIONS.md
If you need any other file, a package, a config or a UI file, stop and ask me.

## Do this

1. Read only the exams module registration migration (the pattern), the teaching assignments migration and controller, the permission middleware and the files above. Use grep -n and sed ranges.
2. Branch from current main: r43/timetable-periods.
3. Test first (synthetic data only). Failing tests for: the default school days with no row (and that GET creates nothing); saving days and a valid period list and reading it back; positions follow the submitted chronological order; update in place keeps ids; a period added, renamed and re-timed; a removed period is deleted when not in use and refused with 409 when inUse() is true; invalid cases rejected with 422 and nothing written: zero days, a day outside 1 to 7, duplicate days, no periods, more than 12 periods, only break periods, duplicate names, name too long or empty, start not before end, overlapping periods, a non-chronological order, a malformed time, a foreign or duplicate id; an identical resubmission writes nothing and keeps timestamps; read endpoints write nothing; branch denial (another branch's admin), timetable module off, permission denial (teacher, accountant, student account, unauthenticated) on read and write including direct requests; owner and group admin can read but not write (403); Branch Admin can read and write; an owner who also holds a Branch Admin role can write; the owner permission set is exactly the previous set minus timetable.manage; the workspace operations modules include timetable for Branch Admin, owner and group admin and not for teacher, accountant or student; a branch provisioned after the change gives the admin role both permissions and the teacher role neither; writes are refused during subscription grace; the migration adds the module to the five tier plans idempotently and leaves other plans alone; migration rollback and reapply on SQLite and idempotent grants. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no (no UI in this part). Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. If the change will exceed about 500 changed lines, stop after the first coherent part (migration, models, API, permissions and tests), push, and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the docs as above and record the decisions in docs/DECISIONS.md (one period set per branch, school days default, chronological positions, in-place update, timetable module and plans, permissions and view-only owners, teacher timetable later, no audit or history yet).
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs php artisan migrate --force and no frontend rebuild, that there is no screen yet (part 2), that the in-use guard is a placeholder for R43-B, that setup changes are not audited, and how branches on non-tier plans get the module.

Do not start the screen, R43-B, R43-C or any other task. No OTP work.
