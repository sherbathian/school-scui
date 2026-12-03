# R7-C · Finance cutover check

Run from the Laravel backend in a current-schema restored copy first. Run the same command from the production PHP runtime for the confirmed branch ID and business date before approving the write boundary.

```sh
php artisan finance:cutover-check 1 --cutover=2026-12-05
php artisan finance:cutover-check 1 --cutover=2026-12-05 --mapping-evidence=/private/branch-mapping.json --list
```

Use the approved branch ID and date in place of the examples. Keep the evidence file in a restricted local directory. The command reads database state and local evidence. It applies no configuration or accounting changes. Exit 0 means READY. Exit 1 means NOT READY and names the blocking checks. Resolve blockers and record a decision for each warning before activating writes.

| Check | Decision |
| --- | --- |
| 1 · Branch | Resolve a missing or inactive branch and confirm the environment. |
| 2 · Finance modules | Verify the server switches, branch modules and effective read/write access. Leaving posting off during rehearsal is expected. |
| 3 · Timezone | Configure an unset timezone before opening periods. Confirm a timezone other than Asia/Karachi with the finance owner. |
| 4 · Accounting period | Arrange an open period covering cutover. |
| 5 · Opening balance | Investigate postings earlier than cutover. The ledger requires an opening balance date on or before the first posting and within the open period through the current business date. |
| 6 · Unjournaled charges | Reconcile the unpaid minor-unit total and substantiate any opening balance coverage per obligation. An aggregate opening entry alone cannot prove coverage. Until formally resolved the command reports a blocker. Use `--list` for up to 50 charge IDs. |
| 7 · Legacy balances | Decide which collectible obligations carry forward and which remain in the archive. The preview uses current invoice status and payments through the previous day. |
| 8 · Overlap | Supply signed mapping evidence, correct validation errors, and assign one system to each confirmed obligation. Missing evidence leaves overlap unverified. |
| 9 · v4 activity | Review and account for likely test receipts before cutover. Counts use the first recorded Finance posting enablement where available. With no recorded enablement the check scans all dates, including pilot activity. |
| 10 · Legacy freeze | Coordinate the handoff to v4 when writes are enabled. Confirm the rollback owner and preserve ledger history. |

## Mapping evidence

Have the finance owner reconcile the legacy invoice and v4 charge IDs against the approved fee-type crosswalk, billing month, same student, original amount and currency. Save the signed-off pairs as a local JSON object. Use integer IDs, a YYYY-MM month and uppercase three-letter currencies. The mapping check runs through the day before cutover.

```json
{
  "invoice_links": [
    {
      "invoice_id": 101,
      "charge_id": 201,
      "billing_month": "2026-11",
      "legacy_fee_type_id": 3,
      "v4_fee_type_id": 9,
      "invoice_currency": "PKR",
      "charge_currency": "PKR"
    }
  ]
}
```

The IDs are synthetic examples. The existing preview can also accept a `receipt_allocations` list of objects with `receipt_id` and `allocations` containing `charge_id` and `amount_minor`. Omit those allocations when checking only obligation overlap. A confirmed match does not establish a cash-payment match.
