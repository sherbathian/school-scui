# Codex prompt: R39-E part 2, release bar in the marks register

Paste everything below the line into Codex. R39-E part 1 (PR #100, release API, locks, audit and report card banner) is merged.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. This is part 2 of the R39-E task: the release bar and read-only lock in the marks register screen only. Find the brief with ls docs/tasks | grep R39-E and use that exact file name (it is docs/tasks/R39-E-release-results.md). The release API, migration, permission, locks, audit and report card changes from PR #100 are already approved and merged; do not change them.
If backend/app/Http/Controllers/Api/ExamResultReleaseController.php is not on main, stop and tell me.

Tahir approves the following on 5 Dec 2026 for this part:

## Approved policy (UI)

- **Release bar:** above the register table in backend/resources/js/pages/Admin/branch/ExamMarks.jsx, shown once a grade and section are chosen (the release unit is exam, grade and section, so the bar does not depend on the chosen subject). It loads GET /schools/{school}/exams/{exam}/release with grade_id and section_id and shows exactly one of:
  - "Not released" (state not_ready, with no missing entries, for example an archived exam or an empty section),
  - "Incomplete: n missing entries" (state not_ready with missing_entries above 0),
  - "Ready to release" (state ready),
  - "Released on <date> by <name>, version n" (state released).
  Show the last release-history rows (up to five) in a collapsible list: version, released on and by, and if withdrawn, withdrawn on and by and the reason. Refresh the bar when the grade or section changes, after a successful save of marks, after a release and after a withdrawal.
- **Buttons (only when the response says can_release is true):**
  - "Release results": enabled only in the ready state; otherwise disabled with the reason shown next to it (missing entries, archived, no eligible students). Ask for a confirmation dialog stating that released results lock the section's marks and that withdrawal needs a written reason.
  - "Withdraw release": shown only in the released state. Opens a dialog with a required reason textarea (10 to 500 characters, with a live counter; the confirm button is disabled until the length is valid). Show server validation errors in the dialog.
  Users without can_release see the status and history only, with no buttons.
- **Locked register:** when the state is released, the register becomes read-only: the marks inputs, Absent checkboxes and Save button are disabled or hidden, and a clear note says "Released results are locked. Withdraw the release to correct marks." The note must not hide the data. Viewers (view-only) see the same lock note. If a save is attempted and the API returns 409 for a locked student, show the server message visibly and keep the user's unsaved input.
- **Errors:** show 403, 409 (including "N marks entries are missing" and "Unarchive the exam first") and 422 and network failures visibly in the bar or dialog without losing the user's other state. Disable buttons while a request is running so a double click cannot send two requests.
- **Safety and layout:** render all text as React text, never HTML (including the withdrawal reasons and names). No new endpoints. The phone layout must stay usable. Do not duplicate any release or locking logic in JavaScript beyond reading the server state.
- **Out of scope:** any change to the release API, permissions, locks or audit; student or guardian pages; notifications; exports; report card changes; grading changes; legacy finance changes; unrelated refactors; OTP and phone-only registration.

## Approved files

- backend/resources/js/pages/Admin/branch/ExamMarks.jsx
- backend/resources/js/pages/Admin/BranchWorkspace.jsx or ExamSetup.jsx only if a prop must be passed through (say if you needed it)
- docs/PROGRESS.md, docs/DECISIONS.md and the R39-E brief (record part 2 as done)
If you need a PHP change, a migration, a config, a package or any other file, stop and ask me.

## Do this

1. Read only the files you must edit and the release controller response shape. Use grep -n and sed ranges.
2. Branch from current main: r39/release-results-screen.
3. Build the bar. Run npm run build once (Frontend build: yes).
4. Browser smoke test (required: if a headless browser or Playwright is not available, say so clearly and do not fake it). With synthetic data: (a) an incomplete section shows "Incomplete: n missing entries" and a disabled Release button with the reason; (b) after the last entry is saved the bar becomes Ready and Release works behind the confirmation; (c) after release the register is read-only with the lock note, the history shows version 1, and the report card for that section has no provisional banner; (d) withdrawing with a 5-character reason keeps the confirm button disabled, a valid reason withdraws, unlocks the register and shows the reason in history; (e) correcting a mark and releasing again shows version 2; (f) a view-only user (for example an owner) sees status and history but no buttons; (g) phone-width layout; (h) rapid double click on Release sends one request.
5. Run the full suite once on SQLite before pushing; all tests must pass, none skipped (no PHP change is expected, so this is a regression check).
6. Stop at about 400 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the docs as above.
9. Final answer in the 12-line AGENTS.md format. In Tests, say which smoke steps ran and which did not. Under Risks, note that deployment needs a frontend rebuild and no migration, and that released results stay staff-only until R39-F and G.

Do not start R39-F, R39-G1, R39-G2, R42 or the timetable. No OTP work.
