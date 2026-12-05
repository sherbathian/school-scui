# R40 · Per-branch Finance enablement

Status: Approved by Tahir on 2 Dec 2026. Merged in PR #77. Depends on R31 and R37-A merged. Run before R35. Frontend build: no (see Touch).

## Goal

Let a platform admin turn Finance on for each branch from Branch modules, and separately turn on receipt posting for that branch. Today finance is limited to one branch through server settings. No existing branch is changed by this task: every branch starts with Finance off.

## Approved policy

- **Initial state:** every branch, including every existing branch, starts with Finance OFF and posting OFF. Nothing is enabled automatically. The one branch already configured through server settings keeps working exactly as it does now.
- **Two switches per branch**, both in Branch modules and both audited like other module changes:
  1. `finance`: read-only. The branch can view finance data (overview, journal, reports, challans). Receipts cannot be posted or reversed.
  2. `finance_posting`: depends on `finance`. Lets users with the right branch permission post and reverse receipts, within an open accounting period.
- **Server-wide master switches stay as emergency controls.** `FINANCE_OPERATIONAL_ENABLED` must be true, the currency must be PKR, and `FINANCE_OPERATIONAL_WRITES_ENABLED` must be true for any posting, in production only. If a master switch is off, the branch toggles do nothing.
- **Permissions are unchanged.** Posting still needs the existing receipt permissions and an open accounting period. Module toggles never grant a user any permission.
- **Legacy billing is not touched here.** R35 will later freeze legacy billing only when `finance_posting` is on for the branch, not when `finance` is on read-only.
- **Currency:** one declared currency, PKR, as already decided. No multi-currency work.

## Read

`AGENTS.md`, `backend/app/Services/BranchFinanceAvailability.php`, `backend/config/finance_reporting.php`, `backend/app/Services/BranchModules.php`, `backend/database/migrations/2026_11_24_170000_add_reports_module.php`, `backend/database/migrations/2026_11_19_065757_create_branch_module_catalogue.php`, `backend/app/Http/Controllers/V4ChallanController.php`, and the callers of `BranchFinanceAvailability` (`FeeMasterController`, `ExpenseController`, `PostedFamilyReceiptController`, `BranchAccountingPeriodController`, `BranchFinanceAuditController`, `BranchFinanceReconciliationReportController`).

## Touch

- `backend/database/migrations/<new>_register_finance_modules.php` (new, reversible): add `finance` and `finance_posting` to the module catalogue, with `finance` depending on `fees` (confirm the slug) and `finance_posting` depending on `finance`. Insert nothing into any branch's enabled state.
- `backend/app/Services/BranchFinanceAvailability.php`: allow a branch when the master switches pass and either it is the branch configured in server settings (unchanged behaviour) or its `finance` module is enabled; for writing, also require `finance_posting` enabled (the configured branch keeps its current rule).
- `backend/app/Http/Controllers/V4ChallanController.php`: it currently reads the settings directly. Switch it to the service so challans follow the same rule.
- `backend/tests/Feature/BranchFinanceEnablementTest.php` (new).
- `docs/PROGRESS.md` and `docs/DECISIONS.md`.

Stop and ask if: the admin Branch modules screen hard-codes its module list in JavaScript (a frontend change would be needed); plan entitlements would stop a platform admin enabling a newly registered module for branches that have a subscription (look at how `reports` was handled); another file outside this list reads the finance settings directly; or a new column or table seems necessary.

## Tests first and acceptance

Test the production path by faking the production environment where needed.

1. After the migration, no existing branch has either module enabled, and every branch behaves as before. The configured pilot branch is unchanged.
2. `finance` on, `finance_posting` off: the branch can read finance screens and print challans, and receipt posting and reversal are refused.
3. Both on, but the server-wide writes switch off: posting is refused.
4. Both on, writes switch on, user with the posting permission and an open period: posting works. A user without the permission is still refused.
5. Enabling one branch does not affect any other branch.
6. `finance_posting` cannot be enabled without `finance`, and `finance` needs `fees`, through the existing dependency rules.
7. Challans follow the same availability rule as the other finance screens.
8. The migration is reversible and creates no duplicates when run twice in a fresh test database.
9. Enabling or disabling either module appears in the existing module audit log.

## Out of scope

Legacy billing freeze (R35), any permission changes, multi-currency, new finance screens, receipt or accounting rules, OTP and phone-only registration.
