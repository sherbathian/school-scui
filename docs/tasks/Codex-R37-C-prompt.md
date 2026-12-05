# Codex prompt: R37-C v4 defaulters list

Paste everything below the line into Codex. Before sending, check that docs/tasks/R37-C-v4-defaulters-list.md is on main (it is, as of the R36 merge).

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R37-C-v4-defaulters-list.md
If it is not on main, stop and tell me. Do not recreate it.

Tahir approves the following on 2 Dec 2026 as the approved policy for R37-C:

- **Source:** v4 charges (net amount, after R32 discounts), effective receipt allocations and reversals. Legacy cents billing is frozen and is not read. No migration, no new permission, no config change.
- **Overdue rule:** a charge is overdue when its stored due_date is before the as-of date and its remaining amount is above zero. The due date itself is not overdue. Charges with no due_date are NOT treated as overdue; return a count of such charges that still have a balance so nothing disappears silently. Void or cancelled charges are excluded (use the same status exclusion as R37-A and say which).
- **As-of date:** default is today in the branch accounting timezone (Asia/Karachi). Users may pick a past date; the balance then uses receipts and reversals effective by that date, the same basis as docs/R6-Q-reconciled-reporting-and-cutover.md. Reject future dates with a validation error.
- **Remaining amount:** net charge minus effective allocations as of the as-of date. Reversed receipts restore the balance. No late fees. Charges with zero or credit balance are excluded. Compute in integer minor units, not floats.
- **Grouping:** one row per student, with that student's overdue charges nested under it. No family roll-up.
- **Fields per row:** student name, admission number, class and section, guardian name, total overdue amount, oldest overdue due date, days overdue (as-of date minus the oldest overdue due date), and the nested charges (fee type, billing month, due date, remaining). Include guardian phone ONLY if an existing permission rule already limits who can read guardian phone in the student views; reuse exactly that rule and tell me which. If there is no such separate rule, omit the phone.
- **Filters and paging:** class and section, as-of date, and age bucket on days overdue (1 to 30, 31 to 60, over 60). Default sort is total overdue amount descending; also allow sorting by oldest due date and student name. 50 per page.
- **Access:** the branch must have v4 finance enabled for reading (BranchFinanceAvailability::allows, read-only use), the Fees module enabled, and the user must pass the existing fees read permission; if the finance screens use a more specific read permission, use that and report which. Users from other branches, student accounts and unauthenticated users are denied, including direct API requests.
- **Display:** the list goes in FinancePilot.jsx as an Overdue balances section using the existing patterns. Show the currency (branch currency code if one exists, else PKR; say which) and the as-of date used.
- **Out of scope:** CSV, print, organisation totals, reminders and messaging, family roll-up, legacy finance changes, unrelated refactors, OTP and phone-only registration.
- Approved extra file: docs/tasks/R37-C-v4-defaulters-list.md (update Status to Approved and replace the "Proposed" lines with this policy).

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r37/v4-defaulters-list.
3. Test first. Failing tests for: the due-date boundary (due yesterday is overdue, due on the as-of date is not); no-due-date charges excluded and counted; full payment removes the charge; partial payment leaves the remaining amount; a reversal before and after the as-of date changes the balance correctly; a past as-of date gives the balance as it was then; discounted net is used; zero and credit balances excluded; void charges excluded; grouping totals equal the sum of the nested charges; age buckets and sorting; pagination; exact integer arithmetic; escaped output; foreign-branch, disabled-Fees-module, finance-not-enabled, missing-permission, student-account and unauthenticated denials on direct requests. The request is read-only: it writes no rows and no audit events. One commit per behaviour.
4. Touch only the files in the task's Touch list plus the task file above. If you need another file, a migration, a config or a package, stop and ask me.
5. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Run npm run build once (Frontend build: yes). Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
6. Stop at about 500 changed lines, push what is coherent and report.
7. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
8. Update the R37-C row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
9. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs a frontend rebuild and no migration, and state which permission, which guardian-phone rule and which currency source were used.

Do not start R37-D or R37-E, R33 or R34. No legacy finance changes. No OTP work.
