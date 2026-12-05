# Codex prompt: read-only finance cutover check command

Paste everything below the line into Codex. This is a new small task with no brief file yet; you create the brief as part of the work (see Approved files). Sending this is Tahir's approval.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Tahir approves the following task on 5 Dec 2026.

## Goal

Give the finance owner a read-only command that tells them, for one branch and one planned cutover date, whether the branch is ready to start posting v4 receipts, and lists the blockers. It must not change any data. It supports the cutover rules in docs/R6-Q-reconciled-reporting-and-cutover.md and docs/tasks/R7-C-ifs-fresh-start-finance.md.

## Approved policy

- **Command:** php artisan finance:cutover-check {branch} --cutover=YYYY-MM-DD (cutover required, a valid date, and --verbose style listing options below). Style and structure like the existing PreviewBillingReconciliation command (billing:reconcile-preview). Reuse the existing services (BillingReconciliationPreview, BillingObligationMappingPreview, BranchAccountingPeriods, BranchJournal, BranchFinanceAvailability, BranchModules, LegacyBillingFreeze) and do not duplicate their logic. If reusing a service would require changing it, stop and ask me.
- **Read-only:** no inserts, updates, deletes, audit entries, cache writes or queue jobs. Add a test that proves row counts across the finance and billing tables are unchanged after a run.
- **No personal data:** the output contains counts, totals, dates, ids and status words only. No student, guardian or staff names. A --list option may print charge or invoice ids (never names), capped at 50 per check.
- **Checks (each prints PASS, WARN or BLOCKER with a one-line reason):**
  1. The branch exists and is active, and the environment is reported.
  2. Finance modules: whether the finance and finance_posting modules are enabled for the branch, whether the server-wide enabled and writes switches are on, and what BranchFinanceAvailability allows for reading and for writing. Posting not yet enabled is a WARN, not a blocker (the command is run before enabling).
  3. Accounting timezone: set for the branch (blocker if unset) and equal to Asia/Karachi (WARN if different).
  4. Accounting period: an open period exists that covers the cutover date (blocker if not).
  5. Opening balance: whether an opening balance entry exists, and the date of the first journal posting. If the first posting is before the cutover date, WARN. Report that an opening balance can only be posted before the first journal posting.
  6. Unjournaled v4 charges: v4 student fee charges that existed before finance posting was enabled and have no journal entry, with the count and total net amount still unpaid as of the cutover date (using effective receipt allocations as of that date, the same basis as V4OverdueBalances). A non-zero total is a BLOCKER until it is covered by an opening balance or otherwise decided, because a receipt applied to an unjournaled charge would credit a receivable that was never debited.
  7. Legacy billing as of the day before the cutover: the unpaid legacy invoice count and collectible balance, from the existing reconciliation preview. Non-zero is a WARN that needs a decision (carry forward or leave in the archive).
  8. Overlap: the number of v4 charges that map to a legacy invoice according to the existing obligation mapping preview. Non-zero is a WARN (single owner per obligation must be decided).
  9. Existing v4 receipts and reversals: the count of posted receipts and reversals dated on or after the first enabled date. Any receipts before the cutover date is a WARN naming them as likely test receipts.
  10. Legacy freeze: whether legacy writes would be frozen right now (LegacyBillingFreeze) and a WARN reminding that enabling posting freezes legacy writes for the branch.
- **Verdict:** a final line READY (no blockers) or NOT READY with the numbered blockers, and exit code 0 for READY and 1 for NOT READY. WARN items never change the exit code.
- **Output format:** a readable table plus the verdict, with the exact command and cutover date printed at the top.
- **Out of scope:** changing any data, posting an opening balance, enabling any module, creating periods or timezones, new UI, new routes, new permissions, migrations, config, packages, legacy finance changes, OTP and phone-only registration.

## Approved files

- backend/app/Console/Commands/FinanceCutoverCheck.php (new)
- backend/tests/Feature/FinanceCutoverCheckTest.php (new)
- docs/R7-C-cutover-runbook.md (new, short): how to run the command on a restored copy and in production, how to read each line, and what decision each BLOCKER and WARN needs
- docs/tasks/R45-finance-cutover-check.md (new brief recording this approved policy, Status "Approved by Tahir")
- docs/PROGRESS.md and docs/DECISIONS.md
If you need any other file, a migration, a config or a package, stop and ask me.

## Do this

1. Read only the existing command, the services named above and the R6-Q and R7-C documents. Use grep -n and sed ranges.
2. Branch from current main: r45/finance-cutover-check.
3. Test first, with synthetic data only. Failing tests for: a clean branch with timezone set, an open period and no unjournaled charges gives READY and exit 0; each BLOCKER (timezone unset, no open period covering the date, unjournaled unpaid v4 charges) gives NOT READY and exit 1; each WARN case (legacy unpaid invoices, overlap, first posting before cutover, test receipts before cutover, posting not yet enabled, timezone not Asia/Karachi) is reported without changing the exit code; the unjournaled-charge total respects receipts and reversals effective by the cutover date; partial payments count only the unpaid remainder; the date argument is validated; an unknown or inactive branch fails clearly; no names appear in the output; the run writes nothing (row counts unchanged across billing, finance and audit tables).
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the docs as above.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs no migration and no frontend rebuild, that the command was only tested on synthetic data, and that it has not been run against production.

Do not start any other task. No OTP work.
