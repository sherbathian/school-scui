# R6-C · Historical billing reconciliation

## Outcome

Run the merged billing preview and independent MySQL controls against an approved, disposable copy of historical billing data. Establish what can be reconciled and identify exceptions before proposing a cutover.

## Inputs to approve

- An existing sanitised MySQL copy or export, its location, and the branch IDs or organisation in scope.
- The inclusive cutoff date or dates and the evidence for currency and denomination by source. If a date is omitted, use the date of the approved snapshot and label it explicitly. If currency evidence is absent, report amounts in minor units and leave denomination unverified.
- Permission to query the specified copy. Creating a copy from a live system, moving it, or sharing its contents requires a separate instruction naming the source and destination.

## Read (proposed)

- `docs/R6-billing-source-inventory.md`
- `docs/R6-B-billing-reconciliation-verification.md`
- `backend/app/Console/Commands/PreviewBillingReconciliation.php`
- `backend/app/Services/BillingReconciliationPreview.php`
- Only the approved copy's required branch keys, record identifiers, dates, statuses, amount fields and approved matching references. Exclude personal contact information, attachments and raw spreadsheet payloads.

## Touch (proposed)

- `docs/R6-C-historical-billing-reconciliation.md` (new, aggregate results only)
- `docs/PROGRESS.md` (status only)
- Temporary control-query and comparison scripts outside the repository.

## Acceptance checks

- Verify the database target and snapshot identity before any historical queries. Run the command and independent SQL against the same stable snapshot by branch and cutoff.
- Compare invoice gross, dated payments, collectible balances, voids, monthly charges, family receipts, snapshots and expenses separately. Compare every count and amount. Report currency only where confirmed.
- Check predated payments, payments on voids, overpayments, missing creation dates, missing receipt values and possible duplicate or unmatched receipt/payment records. Require independent matching evidence before treating receipts and payments as the same cash event. Keep ambiguous matches open.
- Report aggregates in the repository. Keep any necessary record-level exception detail in the approved environment. Do not write to the historical copy or access the live application database.
- Require zero unexplained variance and a separately approved recovery plan before proposing a cutover. This task makes no posting, finance code, or schema changes.

Frontend build: no
