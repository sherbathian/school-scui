# Codex prompt: R43 timetable, all remaining parts in one file

Paste this whole file into Codex each time. Codex works out which part is next by checking main, does only that one part, opens a pull request and stops. After you merge the pull request, paste the same file again for the next part.

Parts, in order:
- A2: the setup screen (periods and school days)
- B1: slots, class timetable API, clash checks (backend)
- B2: the class timetable editor screen
- C1: teacher access, teacher timetable API, print routes and views (backend)
- C2: the teacher screens and print buttons

Sending this file is Tahir's approval of the R43 design and of every file list below.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the whole R43 timetable plan below on 5 Dec 2026.

## Step 0: choose the part (always do this first)

Update from main and look at what is on main (git fetch, git ls-tree, git log). R43-A part 1 is on main when backend/app/Http/Controllers/Api/TimetableSetupController.php exists. If it is not on main, stop and tell me: nothing in this file can start before it is merged.

Then pick the first part whose marker file is missing on main:
- A2 is done when backend/resources/js/pages/Admin/branch/TimetableSetup.jsx exists.
- B1 is done when backend/app/Http/Controllers/Api/TimetableController.php exists.
- B2 is done when backend/resources/js/pages/Admin/branch/ClassTimetable.jsx exists.
- C1 is done when backend/app/Http/Controllers/TimetablePrintController.php exists.
- C2 is done when backend/resources/js/pages/Admin/branch/TeacherTimetable.jsx exists.
If an unmerged branch for the part already exists (git ls-remote --heads origin 'r43/*'), tell me and stop instead of starting a second one. If all five are done, say so and stop. State which part you chose in your first line of output. Do only that part.

## Approved R43 design (applies to every part)

- One set of periods per branch (A1, done): name, start and end time, break flag, up to 12, plus school days (ISO weekday numbers, default 1 to 6).
- A slot is one subject in one class (grade and section) on one day in one period for one academic session. The teacher is never stored on the slot: it is derived from the R42 teaching assignment (teaching_assignments) for that session, grade, section and subject. Reassigning the teacher in R42 changes the timetable automatically.
- Clash rules: a class cannot have two subjects in one period (database unique); a teacher cannot be in two classes in the same period and day (refused with 409 naming the other class and subject); no override; no combined classes; breaks hold no subject. A period used by a slot cannot be deleted (its times may change).
- Permissions: timetable.manage Branch Admin only; timetable.view Branch Admins, owners and group admins; owners and group admins are view-only (timetable.manage is already excluded for them in User::ownerPermissions()). Teachers get a read-only "My timetable" of their own periods only, authorised by role teacher plus an active staff record linked to the signed-in account, as TeacherExamMarkAccess does for marks. Students, guardians, accountants and group viewers have no timetable access.
- One live timetable per session, no history and no audit entries, read-only during subscription grace (the timetable module is not grace-writable).
- Out of scope for all parts: substitutes, workload limits, availability preferences, rooms, exam timetables, copying timetables, auto-generation, student and guardian views, notifications, audit entries, legacy finance changes, unrelated refactors, OTP and phone-only registration, migrations other than the one named in B1.

## Rules for every part

- Branch name: r43/<short-name> as given in the part. Read only the files you must edit and the pattern files named. Use grep -n and sed ranges.
- Tests first with synthetic data only, one commit per behaviour. Where the rules depend on the production environment, set it in the test.
- Touch only the approved files of the part. Keep every existing test assertion exact (no loosening, no deletion, no skips) and say which existing tests you changed. If you need any other file, a migration (outside B1), a config or a package, stop and ask me.
- Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so. Run npm run build once for parts with a screen. If a headless browser or Playwright is available, smoke test the screen with synthetic data (desktop and phone width); if not, say so and do not fake it.
- Stop at about 500 changed lines. If you reach it, finish the coherent first slice, push and report.
- Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
- Update docs/PROGRESS.md (add or update the part's row) and docs/DECISIONS.md. Create the part's brief where named.
- Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered, including whether a browser smoke test ran. Under Risks, state whether deployment needs php artisan migrate --force and a frontend rebuild.
- Do not start any other part or task. No OTP work.

---

## Part A2: setup screen (branch r43/timetable-setup-screen)

Frontend build: yes. No migration.

Policy:
- A new Timetable section in Branch Operations (academics group) shown to users who hold timetable.view or timetable.manage in a branch where the timetable module is enabled. It uses a tabbed shell so B2 and C2 can add tabs; this part has one tab: Periods and days.
- Capability prop: add a timetableAccess prop for the operations screen in the $accessPage closure of backend/routes/admin.php, computed like examSetup and teachingAssignments: 'manage' with timetable.manage (and the module not read-only), 'view' with timetable.view, else null; null for platform users, other screens, no branch or the module disabled. The API is the real enforcement.
- Periods and days tab (managers): checkboxes for Monday to Sunday (default Monday to Saturday as the API reports), a periods table with name, start time, end time and a Break checkbox, add and remove rows (maximum 12), move up and down, a Save button disabled while saving or when nothing changed, an unsaved-changes indicator, validation as the user types (start before end, no overlap, chronological order, unique names, at least one non-break period) and server errors (422 field messages, 409, 403, network) shown visibly without losing input. Viewers see the same data read-only with no controls. A short note says that changing times is allowed but a period used by the timetable cannot be removed. Render all text as React text, never HTML. Phone layout must work. No new endpoints.

Approved files: backend/resources/js/pages/Admin/branch/TimetableSetup.jsx (new, and the marker file), backend/resources/js/pages/Admin/BranchWorkspace.jsx, whichever file defines the Branch Operations navigation (only to add the Timetable entry), backend/routes/admin.php (only the timetableAccess prop in the $accessPage closure), backend/tests/Feature/TimetableWorkspaceTest.php (new), existing tests with an exact workspace-props assertion (update exactly), docs.

Tests: timetableAccess is 'manage' for Branch Admin, 'view' for owner and group admin, null for teacher, accountant and student account; null when the module is disabled and for platform users; other workspace props unchanged for each role (compare before and after for admin, owner, teacher, accountant).

---

## Part B1: slots and class timetable API (branch r43/class-timetable-api)

Frontend build: no. One migration.

Policy:
- Table timetable_slots: school_id, school_session_id, grade_id, section_id, subject_id, day (small unsigned integer, 1 to 7), timetable_period_id, timestamps. Unique on (school_id, school_session_id, grade_id, section_id, day, timetable_period_id). restrictOnDelete foreign keys, composite where the existing tables allow it: (school_id, grade_id, section_id) to grade_section, (school_id, grade_id, subject_id) to grade_subject, the session, and the period. Reversible, no other data changed.
- Complete TimetablePeriod::inUse() so a period that has slots cannot be deleted by the setup API (409, clear message), and update the A1 test that used a stand-in so it now uses real slots, keeping it exact.
- API (TimetableController): GET /schools/{school}/timetable with session_id, grade_id and section_id returns school_days, periods, the grid of slots (day, period id, subject id and title, derived teacher id and name or null, conflict flag), and the class's subjects with their derived teacher or null. GET with session_id and staff_id (no grade or section) returns that teacher's slots across classes (class title, subject title, day, period), read-only.
- PUT /schools/{school}/timetable for one class section: body session_id, grade_id, section_id and cells (a list of day, timetable_period_id and subject_id or null). Only submitted cells change; null clears; omitted cells stay. At most 84 cells. Everything in one transaction with a row lock on each affected period row so two requests cannot both create a clash. Validation: session active and in the branch; (grade, section) in grade_section and the grade and section active; day in the branch's school days; period belongs to the branch and is not a break; subject linked to the grade; the subject must have an R42 assignment for that session, grade and section whose staff member is active (else 422 "no teacher assigned"); no duplicate cells in the request. Teacher clash: if the derived teacher already has a slot at that day and period in another class section, refuse the whole request with 409 and a message naming the other class and subject (names only, no ids in the message). A request that changes nothing writes nothing.
- Conflict flag on read: a slot is flagged conflict when its derived teacher has another slot at the same day and period, and flagged no_teacher when its subject no longer has an active assigned teacher (both can arise after an R42 reassignment). Reads never modify data. R42's own save is not changed.
- Permissions as in the design: reads require timetable.view or timetable.manage; writes require timetable.manage; enforce branch, module, permission and read-only-in-grace on the server, including direct requests; teachers, accountants and students are denied (the teacher own-timetable access is C1).
- Create the brief docs/tasks/R43-B-class-timetable.md (Status "Approved by Tahir").

Approved files: one migration named like create_timetable_slots, backend/app/Models/TimetableSlot.php, backend/app/Models/TimetablePeriod.php (inUse only), backend/app/Http/Controllers/Api/TimetableController.php (marker file), backend/app/Http/Controllers/Api/TimetableSetupController.php (only if the delete guard message needs adjusting), backend/routes/api.php (new routes only), backend/app/Http/Middleware/RequireSchoolPermission.php (mapping only), backend/tests/Feature/TimetableSlotsTest.php (new), TimetableSetupTest.php (update only the stand-in), docs.

Tests: saving and reading a class grid; only submitted cells change, null clears, omitted stay; identical resubmission writes nothing; a class cannot have two subjects in one period (database unique and API); a teacher clash across two class sections returns 409 naming the other class and subject and writes nothing from that request; a subject with no assigned or no active teacher is rejected; a break period, a day outside the school days, a subject not in the grade, a pair not in grade_section, inactive grade, section or session, foreign ids, duplicate cells and more than 84 cells are rejected; reassigning the teacher in R42 changes the derived teacher on read and flags conflicts and no_teacher correctly without writing; a period with slots cannot be deleted but can be re-timed; the by-teacher read; denial for another branch, module off, permission denial (teacher, accountant, student, unauthenticated), owner and group admin read-only, Branch Admin write; writes refused in grace; concurrent-style duplicate requests cannot both create a clash (lock test as far as the database allows); migration rollback and reapply. Deployment: needs migrate, no frontend rebuild.

---

## Part B2: class timetable editor screen (branch r43/class-timetable-screen)

Frontend build: yes. No migration.

Policy:
- Add a Class timetable tab in the Timetable section (before Periods and days): pickers for session (default current active session), grade and section (the grade's sections); then a grid with the branch's school days across and periods down. Break rows are shaded and not editable. Each editable cell shows its subject with the derived teacher's name; managers choose the subject from a select that lists only the class's subjects, shows each subject's derived teacher (or "no teacher assigned" and disabled), and has a clear option. Flagged slots (conflict, no teacher) are highlighted with a text label, not colour only. Save sends only changed cells with PUT; Save is disabled while saving or when nothing changed; an unsaved-changes indicator and a warning before changing pickers with unsaved changes. A 409 clash message from the server is shown visibly, naming the other class and subject, and the user's edits are kept. Viewers (view only) see the grid read-only. The grid scrolls horizontally on a phone with a sticky period column. Render all text as React text. No new endpoints.

Approved files: backend/resources/js/pages/Admin/branch/ClassTimetable.jsx (new, marker file), the Timetable section file from A2 (only to add the tab), backend/resources/js/pages/Admin/branch/api.js only if a helper is needed, docs. No PHP change is expected; if one is needed stop and ask.

Smoke steps (if a browser is available): fill a grid, save, reload and see it; provoke a teacher clash and see the 409 message with edits kept; flagged slots show their label; viewer mode has no controls; phone width scrolls.

---

## Part C1: teacher access, print routes and views (branch r43/teacher-timetable-print)

Frontend build: no. No migration.

Policy:
- Teacher "My timetable": a teacher (role teacher in the branch) with an active staff record linked to the signed-in account, in a branch where the timetable module is enabled, may call GET /schools/{school}/timetable with session_id and no staff_id, and receives only their own slots (derived from R42 assignments), read-only. A teacher requesting any other staff id, any class grid, the setup endpoints or any write is refused (403). Implement the teacher special case in RequireSchoolPermission.php the way R47 did for marks, with a small service (for example TeacherTimetableAccess) that resolves the active staff record; teachers get the 'timetable' module in User::schoolhouseOperationModules() (teacher list only) and nothing else changes for them. Do not grant teachers timetable.view.
- Print routes (named GET routes in backend/routes/admin.php scoped to the branch, like the report card and challan routes), rendered by backend/app/Http/Controllers/TimetablePrintController.php (marker file) with one Blade view, A4 landscape with print CSS, no JavaScript, all text escaped, Cache-Control private no-store, read-only:
  - class print: /branches/{school}/timetable/print with session_id, grade_id and section_id: branch name, session, class title, school days across, periods down with start and end times, break rows shaded, each cell the subject and the derived teacher's name, the print date. Requires timetable.view or timetable.manage (active branch membership only, no super-admin bypass).
  - teacher print: /branches/{school}/timetable/print-teacher with session_id and staff_id: the same grid for one teacher, each cell showing class and subject. Requires timetable.view or timetable.manage; a teacher may use it without staff_id for their own timetable only (active staff record linked to the account), never with another staff id.
- Admin by-teacher read uses the existing B1 endpoint with staff_id; the staff choices come from the active staff who hold assignments in the session (add this list to the GET response if it is not already there, as a small additive field).
- Create the brief docs/tasks/R43-C-teacher-timetable-and-print.md (Status "Approved by Tahir").

Approved files: backend/app/Http/Controllers/TimetablePrintController.php (new, marker), backend/resources/views/admin/timetable-print.blade.php (new), backend/app/Services/TeacherTimetableAccess.php (new), backend/routes/admin.php (the two print routes, and the timetableAccess prop extended with 'own' for a teacher with an active staff link), backend/app/Http/Middleware/RequireSchoolPermission.php, backend/app/Models/User.php (only the teacher 'timetable' operations module entry), backend/app/Http/Controllers/Api/TimetableController.php (only the own-timetable authorisation and the staff choices field), backend/tests/Feature/TimetablePrintTest.php and TeacherTimetableTest.php (new), existing tests with exact assertions on teacher Operations modules or workspace props (update exactly), docs.

Tests: a teacher with an assigned subject sees exactly their own slots and nothing else; a teacher with an inactive or missing staff link, from another branch, with the module off, or asking for another staff id, a class grid, the setup endpoints or any write is refused; class print and teacher print show the right branch, session, class or teacher, days, periods, times, subjects and teachers, break rows shaded, escaped names (HTML in names is escaped); the print views write nothing; denial for another branch, module off, no permission, student and unauthenticated; owner and group admin can print; a teacher can print only their own; other roles' Operations modules unchanged and the teacher gains only timetable; the prop is 'own' only for a teacher with an active staff link. Deployment: no migration and no frontend rebuild (the screens come in C2).

---

## Part C2: teacher screens and print buttons (branch r43/teacher-timetable-screen)

Frontend build: yes. No migration.

Policy:
- A By teacher tab (admins, owners, group admins; read-only for everyone): pick a session and a teacher from the staff choices, see the teacher's grid (class and subject in each cell), and a Print button opening the teacher print route in a new tab (target _blank, rel noopener noreferrer). The Class timetable tab gets a Print button for the chosen class that opens the class print route the same way, shown only when a class is chosen.
- For a teacher (timetableAccess is 'own'): the Timetable section shows a single My timetable tab, read-only: a session picker limited to sessions that have their assignments, their grid, and a Print button for their own timetable. No other tabs, pickers or controls are shown, and the server does not send teachers class or setup data.
- Layout as in B2 (horizontal scroll with a sticky period column on a phone). Text only, no HTML rendering. No new endpoints.

Approved files: backend/resources/js/pages/Admin/branch/TeacherTimetable.jsx (new, marker), the Timetable section file and ClassTimetable.jsx (only to add the tab, the print buttons and the own-timetable view), docs. If a PHP change is needed stop and ask.

Smoke steps (if a browser is available): admin picks a teacher and sees the grid and print; class print from the class tab; a teacher account sees only My timetable with their own periods and can print it; phone width.
