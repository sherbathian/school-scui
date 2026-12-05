# Codex prompt: R35 per-branch legacy billing freeze

Paste everything below the line into Codex.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R35-per-branch-legacy-billing-freeze.md
If it is not on main, stop and tell me. Do not recreate it.

Approvals from Tahir (2 Dec 2026), so you do not need to stop and ask about these:

- **Freeze trigger (this replaces the trigger wording in the task file):** a branch is frozen only when v4 receipt posting is enabled for it, that is `BranchFinanceAvailability::allows($school, writing: true)` as changed by R40. Finance enabled read-only does NOT freeze legacy billing. The server-wide writes switch is part of that check, so pausing v4 writes unfreezes legacy. Report that behaviour under Risks. Read-only use of the service; do not change it.
- **Frozen writes (for a frozen branch only):** legacy invoice issue and void, legacy payment posting, legacy fee type create, update and delete, and any CSV import path that creates legacy invoices, payments or fee types. Blocked requests return a clear 4xx message saying the branch uses v4 finance, and write nothing.
- **NOT frozen and NOT changed:** reads and exports, the reconciliation reports, FamilyFeeReceiptController and its historical receipt imports, and all v4 charge, receipt, period and journal paths. List these remaining legacy-adjacent writers under Risks in your final answer so I can decide on them separately.
- **Approved files:** the Touch list in the task, plus the legacy write controllers named in docs/R6-billing-source-inventory.md that write legacy invoices, payments or fee types, plus docs/tasks/R35-per-branch-legacy-billing-freeze.md (update the trigger wording in the Policy section to match the trigger above). If you find another writer to those legacy tables outside that list, name it and stop to ask.
- No migration, no config, no new dependency. If one seems necessary, stop and ask.
- Do not delete, convert or alter any legacy row.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r35/per-branch-legacy-billing-freeze.
3. Test first. Failing tests for each acceptance item, using the production environment where the availability rule requires it:
   - a branch with finance_posting on and writes enabled is refused for every frozen write, including direct API requests;
   - a branch with finance on read-only (posting off) still writes legacy as before;
   - a branch with posting on but the server-wide writes switch off still writes legacy as before;
   - a non-enabled branch still writes as before;
   - another branch's enablement does not affect this branch;
   - reads and exports still work on a frozen branch;
   - legacy rows are unchanged after the tests.
4. Smallest code to pass. One commit per behaviour. Use the new LegacyBillingFreeze service so each controller change is a one-line guard.
5. Add the retirement-gate checklist to docs/PROGRESS.md as written in the task (documentation only).
6. Record decisions in docs/DECISIONS.md and update the R35 row in docs/PROGRESS.md.
7. Full suite once on SQLite before pushing. All tests must pass, none skipped. Frontend build: no. Run the touched tests on MySQL if a disposable MySQL is available; otherwise say so.
8. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
9. Final answer in the 12-line AGENTS.md format. In the Tests line, state which acceptance items each test covers and anything not covered.

Do not start R33, R34 or R37. No OTP work. No UI changes.
