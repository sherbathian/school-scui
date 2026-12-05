# Codex prompt: R37-D paid v4 defaulters report

Paste everything below the line into Codex. R37-C (PR #79) is merged and docs/tasks/R37-D-v4-defaulters-report.md is on main.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R37-D-v4-defaulters-report.md
If it is not on main, stop and tell me. Do not recreate it. If V4OverdueBalances.php is not on main, stop and tell me.

Tahir approves the following on 2 Dec 2026 as the approved policy for R37-D:

- **What it is:** an "Overdue balances (v4)" report in the paid Report Centre, built on the merged R37-C query (V4OverdueBalances). Same overdue rule, same as-of date rule (default today in the branch accounting timezone, past dates allowed, future dates rejected), same filters (class and section, as-of date, age bucket) and same sort options as the R37-C screen.
- **On-screen report:** the same per-student rows and fields as R37-C (student name, admission number, class and section, guardian name, overdue amount, oldest due date, days overdue, nested charges), plus totals at the top: total overdue amount, number of students, and overdue amount by class. Show currency and the as-of date.
- **CSV export:** one row per student with the same fields as the screen, plus one column per total is NOT needed; put the totals only in the screen and print view. Include only the filtered result for the chosen as-of date, not a paginated page. Use UTF-8 with a BOM so Excel shows Urdu names correctly. Protect against spreadsheet formula injection: any cell that begins with =, +, - or @ is prefixed with a single quote. Amounts are written as decimal PKR with two places. Filename: overdue-balances-<branch code>-<as-of date>.csv.
- **Print view:** A4 with print CSS and no JavaScript, same layout conventions as the R37-A challan and R37-B receipt views. Shows branch name, as-of date, filters used, totals, and the student rows. The CSV, the print view and the on-screen report must show identical rows and totals for the same filters and date. Add a test that proves this.
- **No guardian phone.** No phone numbers anywhere in the screen, print or CSV.
- **Access:** the paid Reports module (use BranchFinanceReconciliationReportController::reportsEnabled), the Fees module, the existing fees.view permission, and v4 finance enabled for the branch (BranchFinanceAvailability::allows, read-only). Apply these checks independently to the screen, the CSV route and the print route, including direct requests. Student accounts, other branches and unauthenticated users are denied.
- **Read-only:** no rows written. Follow whatever logging or audit pattern the other Report Centre exports already use. Do not add a new audit system; say in Risks whether the existing exports are audited and whether this one is.
- **Out of scope:** organisation or multi-branch totals, bulk reminders and messaging, family roll-up, legacy finance changes, unrelated refactors, OTP and phone-only registration.

Approved files (the task's Touch list plus these, so you do not need to stop for them):
- backend/app/Services/V4OverdueBalances.php: only to extract an unpaginated method (for example rowsForBranch) that forBranch() then calls and paginates. forBranch() output must be byte-for-byte unchanged. Do not change the overdue rule or any other behaviour. R37-C tests must pass untouched.
- backend/routes/admin.php: two named GET routes for the CSV and print views, scoped to the branch.
- resources/views/ (one new Blade print view).
- docs/tasks/R37-D-v4-defaulters-report.md (update Status to Approved and replace the "Proposed" lines with this policy).
If you need any other file, a migration, a config or a package, stop and ask me.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r37/v4-defaulters-report.
3. Test first. Failing tests for: the report rows and totals equal the R37-C list for the same filters and date; CSV rows equal the screen rows; print rows equal the screen rows; totals by class add up to the total; BOM and formula-injection protection (a student name starting with = is prefixed); a past as-of date; filters and age buckets; escaped HTML in print; no phone in any output; denial on screen, CSV and print for: other branch, Reports module off, Fees module off, finance not enabled, missing fees.view, student account, unauthenticated, all including direct requests; the exports write no rows. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run npm run build once (Frontend build: yes). Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the R37-D row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs a frontend rebuild and no migration, that exports contain student and guardian names, and whether exports are audited.

Do not start R37-E, R33 or R34. No legacy finance changes. No OTP work.
