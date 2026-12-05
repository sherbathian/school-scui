# Codex prompt: R37-E dashboard v4 cards at cutover

Paste everything below the line into Codex. R37-C and R37-D are merged and docs/tasks/R37-E-dashboard-overdue-indicator.md is on main (confirm the exact file name with ls docs/tasks | grep R37-E).

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only the R37-E task file (docs/tasks/R37-E*.md).
If it is not on main, stop and tell me. Do not recreate it. If V4OverdueBalances.php is not on main, stop and tell me.

Tahir approves the following on 2 Dec 2026 as the approved policy for R37-E:

- **Which branches change:** only branches where v4 receipt posting is on, that is BranchFinanceAvailability::allows($school->id, writing: true) (read-only use, same trigger as the R35 legacy freeze). Every other branch keeps today's dashboard exactly as it is. If the server-wide writes switch is paused, the branch reverts to the legacy cards, consistent with R35.
- **Replace the data, keep the cards:** on a changed branch, replace the legacy "Unpaid fee invoices" and "Fees received this month" cards with v4 cards. Do not read fee_invoices or fee_payments for these cards on a changed branch, and never alter legacy rows.
- **Overdue card:** label "Overdue (v4)". Value is the total overdue amount in PKR and the number of students (for example "PKR 120,000.00 · 14 students"), from the merged R37-C query (V4OverdueBalances) as of today in the branch accounting timezone (branch_accounting_settings.timezone, falling back to Asia/Karachi). Integer minor units, no floats.
- **Collection card:** label "Collected this month (v4)". Value is the total amount of v4 posted receipts whose accounting date falls in the current calendar month in that timezone, excluding any receipt that has an effective reversal (reversal with a period and an accounting date on or before today). Use the same receipt and reversal tables and rules as V4OverdueBalances::effectiveAllocations. Say in Risks that a receipt posted last month and reversed this month is not counted this month (simple definition).
- **Who sees them:** exactly the users who see the old finance cards today (fees module enabled, fees.manage, not Teacher). No new access for anyone. Teachers and other branches see no change.
- **Student dashboard:** on a changed branch, hide the legacy "My unpaid fee invoices" card, because it reads frozen legacy data and would look current. Do not add any v4 card for students. On other branches the student card is unchanged. Flag this under Decisions.
- **Labels come from the server.** No frontend change is expected (Frontend build: no). If a label or card is hard-coded in JavaScript so that a frontend change is needed, stop and ask me.
- **No caching and no new infrastructure.** Do measure the cost: report in Risks how many queries the new cards add and how the overdue query scales (it loads all overdue charges for the branch).
- **Out of scope:** new widgets, the dashboard widget framework and WidgetRegistry, cross-branch counts, organisation totals, legacy archive changes, legacy finance changes, unrelated refactors, OTP and phone-only registration.

Approved files (the task's Touch list plus these, so you do not need to stop for them):
- backend/app/Http/Controllers/AdminDashboardController.php
- backend/tests/Feature/V4DashboardOverdueTest.php (new)
- backend/tests/Feature/AdminDashboardTest.php: only if an exact assertion about the legacy finance cards needs a change. Keep every assertion exact (no loosening, no deletion, no skips) and add a test that other branches' cards are unchanged.
- docs/tasks/R37-E task file (update Status to Approved and replace the "Proposed" lines with this policy).
If you need any other file, a migration, a config or a package, stop and ask me.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r37/dashboard-v4-cards.
3. Test first. Failing tests for: a branch with posting on shows the v4 cards and not the legacy ones; a branch with finance read-only (posting off) keeps the legacy cards; a branch with posting on but the server-wide writes switch off keeps the legacy cards; a branch without finance keeps the legacy cards; the overdue amount and student count match V4OverdueBalances; the collection total counts this month's receipts, excludes reversed ones and excludes last month's; timezone boundary (a receipt on the last day of the month); zero overdue and zero collected render as zero; admin and accountant see the cards, a teacher does not, another branch's user does not; the student's legacy card is hidden on a changed branch and unchanged elsewhere; no legacy rows are read or changed for a changed branch (assert unchanged row counts and values). One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 300 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the R37-E row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs no frontend rebuild and no migration, and give the query-cost note.

Do not start R38, R39, R33 or R34. No legacy finance changes. No OTP work.
