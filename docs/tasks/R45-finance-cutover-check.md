# R45 · Finance cutover check

Status: Approved by Tahir. Merged in PR #106. Frontend build: no.

## Goal

Check one branch for v4 receipt posting readiness on a planned business date without changing data.

## Approved policy

- Require a positive branch ID, an active branch and a valid ISO date. Report the environment, branch and server Finance switches, effective read and write availability, accounting timezone and open period.
- Report the opening balance and first journal posting date. Block on positive pre-activation unjournaled v4 receivables until the finance owner verifies coverage or resolves them. Use the existing effective allocation query through the cutover date.
- Read legacy unpaid invoice count and collectible balance through the previous day from the reconciliation preview. Evaluate optional local mapping evidence through that same date. Missing evidence warns, confirmed overlaps warn, and invalid evidence blocks without exposing the file.
- Report posted receipts, reversals, likely test receipts and legacy freeze. Exit 0 for READY or 1 for NOT READY with numbered blockers. Output includes no personal data. Optional listing is capped at 50 charge IDs.
- Check the restored copy before production. This task makes no production changes.

## Touch

- `backend/app/Console/Commands/FinanceCutoverCheck.php`
- `backend/app/Services/V4OverdueBalances.php` (make the existing allocation query public)
- `backend/app/Services/BillingReconciliationPreview.php` (add `legacy_invoices.unpaid_count` in the existing calculation)
- `backend/tests/Feature/FinanceCutoverCheckTest.php` and `backend/tests/Feature/BillingReconciliationPreviewTest.php`
- `docs/R7-C-cutover-runbook.md`, `docs/PROGRESS.md`, `docs/DECISIONS.md` and this brief
