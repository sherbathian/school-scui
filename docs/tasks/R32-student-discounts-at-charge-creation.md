# R32 · Student discounts at charge creation

Status: Approved by Tahir on 1 Dec 2026. Merged in PR #72. Depends on R31 merged. Frontend build: no.

## Goal

Apply a student's active fee discounts when a v4 student fee charge is created, and store gross, discount and net amounts. Today the assignment code copies the fee master amount without applying discounts (see R6 assessment).

## Approved policy

- Apply discounts at charge creation only. Existing charges are not changed. They are handled through the opening-balance review.
- Store gross, discount and net on the charge. Net is what receipts, balances, reports and journal entries use.
- Fixed and percentage discounts both apply. Net never goes below zero.
- Repeating an assignment for the same master, student and billing month stays idempotent and does not re-apply or change a discount.
- Branch scope, module access and permissions stay as they are. Finance-enabled branches journal the net amount, not the gross.

## Proposed rule for several discounts (confirm in the PR)

If a student has more than one active discount that matches the charge, apply each once: fixed amounts first, then percentages on the remaining amount. Round half up to the minor unit once per charge. If this rule is wrong, stop and report rather than guessing.

## Read

- `AGENTS.md`
- `backend/app/Http/Controllers/Api/FeeMasterController.php` (charge assignment only)
- `backend/app/Http/Controllers/Api/FeeDiscountController.php` (how discounts are stored)
- `backend/app/Models/StudentFeeCharge.php`
- `backend/app/Services/PostFamilyReceipt.php` and the R31 journalling of new charges (to confirm which amount they read)
- `docs/R6-billing-consolidation-assessment.md`

## Touch

- `backend/app/Services/ApplyStudentFeeDiscount.php` (new)
- `backend/app/Http/Controllers/Api/FeeMasterController.php` (assignment path only)
- `backend/app/Models/StudentFeeCharge.php` (only if a cast or accessor is needed)
- `backend/tests/Feature/StudentFeeDiscountAtChargeCreationTest.php` (new)
- `docs/PROGRESS.md` and `docs/DECISIONS.md`

`PROGRESS.md` says the discount amount on charges was still pending. Check whether a gross or discount column already exists. If a migration is needed, stop and get approval before adding it.

## Tests first and acceptance

1. No discount: net equals gross.
2. Fixed discount, percentage discount, and both together give the expected net, and net never goes below zero.
3. A discount for another student or branch is ignored.
4. Re-running the same assignment changes nothing.
5. A finance-enabled branch journals the net amount, and the journal still balances.
6. Existing charges are untouched.

## Out of scope

Discount CRUD changes, invoice generation, legacy billing, and any change to existing charges.
