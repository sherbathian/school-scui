# Codex prompt: R33 grace-period policy (Part 1)

Paste everything below the line into Codex. docs/tasks/R33-grace-period-policy.md is on main and already approved. This prompt covers Part 1 only. Part 2 (reminder emails) is a separate later task and needs a configured mail provider.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file, Part 1 only: docs/tasks/R33-grace-period-policy.md
If it is not on main, stop and tell me. Do not recreate it. Do NOT build Part 2 (reminder emails).

Approvals from Tahir (2 Dec 2026), on top of the approved policy in the task file. Treat all of this as approved so you do not need to stop for it:

- **Default grace:** 14 days. Add backend/config/subscriptions.php with one value, grace_days (default 14, overridable with an environment variable). When a subscription has ended, or has status 'grace', and has no explicit grace_ends_at, grace runs until ends_at plus grace_days. An explicit grace_ends_at still wins. If a subscription is in 'grace' status with neither ends_at nor grace_ends_at, treat it as no grace (as today) and say so under Risks.
- **Writable during grace (everything else stays read-only exactly as today):**
  1. Attendance writes (module slug attendance). This also covers the staff attendance module slice when it is built later.
  2. v4 fee receipt posting and reversal (PostedFamilyReceiptController post and reverse paths), including what BranchFinanceAvailability needs so the finance and finance_posting modules are not blocked by grace. Accounting period open and close, fee setup, charge assignment and everything else in the fees module stay blocked in grace.
  3. Legacy fee payment recording and legacy family receipt posting, for branches that are not frozen by R35, so a late renewal never stops a school collecting fees. Legacy invoice issue and void, and legacy fee type changes, stay blocked in grace. Flag this under Decisions as an extension to confirm.
- **Still blocked in grace:** fee setup, student and staff changes, expenses, notices writes, website pages and anything not listed above.
- **Never:** delete data, change the public listing, or change what happens after grace ends (modules switch off as today, data kept).
- **Mechanism:** prefer the smallest change. For example a constant list of grace-writable module slugs in BranchModules (attendance, finance, finance_posting) and a per-call exemption parameter on assertEnabled() for the receipt endpoints that sit inside the fees module. Do not make the whole fees module writable in grace.
- **Approved files** (the task's Touch list plus these, so you do not need to stop for them): backend/app/Services/BranchModules.php, backend/config/subscriptions.php (new), backend/app/Services/BranchFinanceAvailability.php, backend/app/Http/Controllers/Api/PostedFamilyReceiptController.php, backend/app/Http/Middleware/RequireSchoolPermission.php (only if the receipt or attendance routes are gated there and need the same exception), the legacy payment and family receipt controllers (FeeInvoiceController payment method and FamilyFeeReceiptController, exception only), backend/tests/Feature/GracePeriodPolicyTest.php (new), docs/tasks/R33-grace-period-policy.md (mark Part 1 as in progress), docs/PROGRESS.md, docs/DECISIONS.md. If you need a route file, a migration, a package, a UI change or any other file, stop and ask me.
- **Out of scope:** Part 2 reminders, plan tiers (R34), the legacy freeze logic (R35) beyond keeping it working, OTP and phone-only registration, UI changes.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r33/grace-period-policy.
3. Test first. Failing tests, using the production environment where the availability rule needs it, for:
   - a subscription with no grace end date gets 14 days after its end date, and an explicit grace_ends_at still wins;
   - in grace, attendance writes succeed;
   - in grace, v4 receipt posting and reversal succeed for a branch with finance and finance_posting on and the server-wide writes switch on, and are still denied without the receipt permission or an open period;
   - in grace, legacy payment recording and legacy family receipt posting succeed on an unfrozen branch, and are still refused on a branch frozen by R35;
   - in grace, fee setup, charge assignment, accounting period changes, legacy invoice issue and void, legacy fee type changes, student writes, staff writes, expense writes, notice writes and website writes are refused with the existing read-only message;
   - after grace ends, modules switch off as before and nothing is deleted;
   - the free public listing is unaffected in every state;
   - permission, branch and module checks still apply on direct requests during grace.
   One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the R33 row in docs/PROGRESS.md (Part 1 done, Part 2 pending) and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note that deployment needs no migration and no frontend rebuild, and that Part 2 is pending.

Do not start Part 2, R34, R38 or R39. No OTP work.
