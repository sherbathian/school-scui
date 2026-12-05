# R6-C · IFS historical billing reconciliation

## Result

The reconciliation preview and independent MySQL controls matched for all six billing sources at the 2026-11-25 inclusive cutoff. The local IFS copy contained no family receipts or legacy snapshots. Tahir confirmed that these are demo records and that there are no older family receipts or monthly balance records outside the local database. The local copy is the complete IFS dataset for this review.

## Scope and method

- IFS resolved to exactly one branch, ID 1, in the approved local Schoolhouse MySQL database.
- Copied only that branch's billing identifiers, amounts, dates and statuses from a single read-only source snapshot into a newly created local MySQL 8.4.5 database. Reference matching used salted fingerprints computed in MySQL. Personal contact fields, raw import payloads, free-text descriptions and attachments were excluded.
- Verified the Laravel connection pointed to the disposable database. Two preview invocations returned identical output and issued only SELECT queries. Independent SQL computed the source controls against the same copy.
- The cutoff is the copy date in Asia/Karachi. Invoice creation date and payment, receipt and expense dates use the inclusive day. Charges and snapshots use the billing month. The invoice status is the status stored at copy time.
- Tahir confirmed that IFS invoices, payments, monthly charges and expenses are recorded in PKR. The table preserves the verified MySQL values in minor units at scale 2, where 100 minor units equal PKR 1.00. Keep legacy invoices, monthly charges and cash totals separate.

## Expected and actual results

| Source | Independent MySQL control | Preview |
| --- | --- | --- |
| Legacy invoices | 3 invoices, gross 900,000, collectible 150,000 | 3 invoices, gross 900,000, collectible 150,000 |
| Legacy payments | 3 payments, amount 750,000 | 3 payments, amount 750,000 |
| Monthly student charges | 4 charges for 2026-11, amount 2,400,000 | 4 charges for 2026-11, amount 2,400,000 |
| Family receipts | 0 records, no payable, received or balance amount | 0 records, no payable, received or balance amount |
| Legacy snapshots | 0 records and no monthly totals | 0 records and no monthly totals |
| Expenses | 2 records, amount 925,000 | 2 records, amount 925,000 |

All monetary and count variances were zero for the compared outputs. The three legacy payments account for the difference between legacy invoice gross and collectible balance. The v4 monthly charge total was not applied to that balance.

## Exception checks

- Zero void invoices, payments on voids, overpaid invoices, predated payments, invoices without a creation date, or payments on undated invoices.
- Zero repeated nonblank payment-reference groups in the copied records.
- Zero receipt matching candidates because the copy contains zero family receipts. No evidence about how historical receipts allocate to payments follows from this result.
- The copy contains no legacy snapshots. The reconciliation therefore covers balances derivable from records present in the local IFS database.

## Review conclusion

The historical source check is closed for the IFS demo dataset. Family receipt allocation and legacy snapshot migration still need synthetic acceptance cases because those record types are absent from the copy. Establish the mapping between legacy invoices and v4 monthly charges before combining balances. Any production cutover requires separately approved posting and recovery rules and reconciliation against the actual production dataset.

The sanitised MySQL copy remains local for follow-up review. This report was kept local.
