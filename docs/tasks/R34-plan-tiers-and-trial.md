# R34 · Plan tiers and trial

Status: Approved by Tahir on 1 Dec 2026. Depends on R4 and R33. Frontend build: no. Implementation in review.

## Goal

Create the first plan tiers by active-student count and a time-limited trial with all modules, using the existing plan, limit and subscription tables. Rupee prices are not set here.

## Approved policy

- A verified listing is free permanently and never depends on a subscription.
- Management modules are paid. A new organisation gets a time-limited trial with all modules enabled. Proposed default length: 30 days, as a config value.
- Plans use the `max_students` limit already enforced by R4. Placeholder tiers: up to 150, up to 500, up to 1,500, and a custom tier with no cap through a subscription override. These values are placeholders until validated with pilot schools and must be editable in the existing platform plan admin.
- Do not set prices. Leave price fields unset. Pricing will be per student per month with a minimum, and founding schools get a price lock, but the amounts and the lock are decided later.
- Subscription overrides still take precedence over plan limits. An explicit null still means unlimited.

## Read

- `AGENTS.md`
- `backend/database/migrations/2026_11_19_125247_create_v4_platform_entitlements.php`
- `backend/app/Services/BranchModules.php`
- `backend/app/Services/OrganisationStudentLimit.php`
- `backend/app/Http/Controllers/Api/AdminPlatformController.php` (plan administration only)

## Touch

- `backend/database/seeders/PlanTierSeeder.php` (new, idempotent)
- `backend/app/Services/StartOrganisationTrial.php` (new)
- Wherever an organisation is provisioned on verification (found by `grep`, one call site)
- `backend/tests/Feature/PlanTiersAndTrialTest.php` (new)
- `docs/PROGRESS.md` and `docs/DECISIONS.md`

If a price lock, minimum-charge field or any new column is needed, stop and get approval.

## Tests first and acceptance

1. The seeder runs twice with no duplicates.
2. A newly verified organisation gets a trial that ends on the configured date, with all modules enabled.
3. After the trial ends, grace applies as in R33.
4. Tier caps are enforced through the existing R4 checks, and a subscription override wins.
5. The public listing stays free in every state.

## Out of scope

Prices, payment collection, price lock, minimum charge, and OTP.
