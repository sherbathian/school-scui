# Codex prompt: R34 plan tiers and trial

Paste everything below the line into Codex. docs/tasks/R34-plan-tiers-and-trial.md is on main and already approved. R33 Part 1 is merged.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only this task file: docs/tasks/R34-plan-tiers-and-trial.md
If it is not on main, stop and tell me. Do not recreate it.

Approvals from Tahir (3 Dec 2026), on top of the approved policy in the task file. Treat all of this as approved so you do not need to stop for it:

- **Seeder, create-if-missing only.** backend/database/seeders/PlanTierSeeder.php creates these plans by slug if they do not exist, and never updates or deletes an existing plan, limit or module row (platform admins edit them in the existing plan admin, and re-running the seeder must not undo their edits): Starter (max_students 150), Growth (500), Standard (1,500), Custom (max_students limit row with null value, meaning no cap, still overridable per subscription), and Trial (max_students 500, placeholder, flag under Decisions). Set sort_order so tiers appear in that order with Trial last. Leave price_monthly at its column default and say under Decisions that no prices are set. Do not change is_default on any existing plan.
- **Modules per plan:** every tier and the Trial plan include all active modules that are neither core nor in BranchModules' opt-in list (finance and finance_posting stay opt-in per branch and need no plan entitlement). Tiers differ by student count only.
- **Trial on provisioning:** SchoolOrganisations::ensureFor is the single provisioning site. When a newly provisioned organisation has a verified school, create its subscription on the Trial plan with status 'trial', starts_at now, and ends_at now plus trial_days. Add trial_days to backend/config/subscriptions.php (env SUBSCRIPTION_TRIAL_DAYS, default 30). Put the logic in a new service StartOrganisationTrial and call it from ensureFor. Unverified schools still get no subscription, exactly as today.
- **Fallback:** if the Trial plan does not exist yet (the seeder has not been run), keep today's behaviour (default plan, open-ended subscription) so verification never breaks, and say so under Risks.
- **Existing organisations are untouched.** No change to any existing subscription, plan assignment or limit. No data migration.
- **After the trial:** the existing R33 rules apply (trial end, then the 14-day grace, then modules off, data kept). Do not build payment collection or automatic plan assignment; a platform admin moves an organisation to a paid plan through the existing admin. Verify that BranchModules treats status 'trial' with a future ends_at as an active subscription with the Trial plan's entitlements, and treats it as grace then expired after ends_at as R33 defines. If status 'trial' is not handled correctly there, stop and ask me.
- **Student cap:** enforced through the existing R4 checks (OrganisationStudentLimit). A subscription-level override wins over the plan limit, and an explicit null still means unlimited.
- **Public listing:** free in every state, unaffected.
- **Approved files** (the task's Touch list plus these): backend/app/Services/SchoolOrganisations.php, backend/config/subscriptions.php, backend/app/Services/StartOrganisationTrial.php (new), backend/database/seeders/PlanTierSeeder.php (new), backend/tests/Feature/PlanTiersAndTrialTest.php (new), docs/tasks/R34-plan-tiers-and-trial.md (mark In progress), docs/PROGRESS.md, docs/DECISIONS.md. Do NOT add the seeder to DatabaseSeeder. If you need a migration, a new column, AdminPlatformController or any other file, a route, a package, a UI change, stop and ask me.
- **Out of scope:** prices and the price lock, minimum charge, payment collection, reminder emails (R33 Part 2), existing organisation changes, OTP and phone-only registration, UI changes.

Do this:

1. Read only the files in "Read" plus files you must edit. Use grep -n and sed ranges.
2. Branch from current main: r34/plan-tiers-and-trial.
3. Test first. Failing tests for:
   - the seeder creates the five plans with the stated limits and module sets, and running it twice creates no duplicates;
   - the seeder does not overwrite an edited limit, module set or name on an existing plan;
   - a newly verified organisation gets a 'trial' subscription on the Trial plan ending after the configured number of days, with all non-opt-in modules entitled;
   - an unverified school gets no subscription;
   - ensureFor for a school that already has a group changes nothing;
   - with no Trial plan present, provisioning falls back to the previous behaviour;
   - existing organisations and subscriptions are unchanged;
   - the trial student cap (500) and each tier cap are enforced by the R4 check, a subscription override wins, and an explicit null is unlimited;
   - after trial end the branch is in grace for 14 days (R33), then modules are off and nothing is deleted;
   - the public listing is unaffected in every state.
   One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the R34 row in docs/PROGRESS.md and record the decisions in docs/DECISIONS.md.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered. Under Risks, note: no migration and no frontend rebuild; deployment needs the seeder run once (php artisan db:seed --class=PlanTierSeeder) before new organisations get a trial; no prices are set; existing organisations are unchanged.

Do not start R33 Part 2, R38 or R39. No OTP work.
