# Codex prompt: R39 status sync (docs only)

Paste everything below the line into Codex.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. This is a documentation-only task. Tahir approves it on 5 Dec 2026.

## Goal

docs/PROGRESS.md and the R39 task briefs still say "in review" for work that is merged. Bring the status lines in line with what is on main. Change documentation only.

## Approved files

- docs/PROGRESS.md: only the R39-A, R39-B, R39-C, R39-D, R39-E, R39-F and R39-G1 rows
- docs/tasks/R39-A-exam-setup.md, R39-B-exam-marks.md, R39-C-exam-grading.md, R39-D-report-cards.md, R39-E-release-results.md, R39-F-student-results.md and R39-G1-guardian-result-access.md: only the "Status:" line at the top of each
If you need any other file, stop and ask me.

## Do this

1. Branch from current main: docs/r39-status-sync.
2. Verify each item against main before changing it (git log and the files that exist), and do not mark anything merged that is not on main. Merged pull requests, as I understand them: R39-A API #92 and screen #93; R39-B API #95 and screen #96; R39-C #97; R39-D #99; R39-E API #100 and screen #101; R39-F #102; R39-G1 #103. If any of this is wrong, use what main shows and tell me.
3. In docs/PROGRESS.md set each of those rows' status to merged, keep the existing one-line description accurate (remove "in review" wording), and add the pull request numbers. Do not change any other row.
4. In each task brief, change only the Status line: keep "Approved by Tahir", replace "in review" or "Proposed" wording with "Merged in PR #n" (for two-part tasks name both pull requests). Do not touch any other line of the briefs.
5. Do not change code, tests, config, migrations or any other document. No test suite run is needed; say so.
6. Commit once: "docs(exams): sync R39 status with merged work". Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Final answer in the 12-line AGENTS.md format. In Tests write "Not run: documentation only". List the files changed.

Do not start R39-G2, R42, R44 or any other task. No OTP work.
