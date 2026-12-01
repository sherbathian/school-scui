# Decisions to append to `docs/DECISIONS.md` (1 Dec 2026)

Paste these rows at the end of the table at the top of `docs/DECISIONS.md`.

| Date recorded | Decision | Options considered | Decided by |
| --- | --- | --- | --- |
| 1 Dec 2026 | Billing consolidation: v4 charges, receipts and the branch journal (R31) are the single source of truth. Legacy `amount_cents` invoices and payments become a frozen, read-only archive. | Keep two live systems, migrate legacy history, or archive legacy and use v4 only. | Tahir |
| 1 Dec 2026 | Money is stored as integer minor units with one declared currency per branch (PKR to start). Decimals appear only at import and display. Rounding is applied per allocation, and allocations must sum exactly to the payment. | Decimal columns, or integer minor units. | Tahir |
| 1 Dec 2026 | No invoice-by-invoice migration of legacy history. A school with existing dues starts from the verified opening-balance entry. Old history stays as a read-only archive. IFS keeps its confirmed fresh start. | Full migration, or opening balances plus archive. | Tahir |
| 1 Dec 2026 | Finance cutover is per branch, using the existing enablement flag. A branch on v4 finance stops writing legacy invoices and payments. Legacy stays readable. | One global cutover, or per-branch cutover. | Tahir |
| 1 Dec 2026 | Legacy billing tables are retired only after a clean month-end close and a parallel reconciliation report (R7-A) with zero unexplained variance for two to three consecutive months. | Retire immediately after cutover, or after a verification period. | Tahir |
| 1 Dec 2026 | Student discounts are applied when a charge is created. The charge stores gross, discount and net amounts, so receipts and reports agree. | Apply at creation, apply at invoice time, or leave as a separate adjustment. | Tahir |
| 1 Dec 2026 | OTP verification and phone-only registration are deferred. Email verification (R8-A) remains the claim baseline. | Build OTP now, or later. | Tahir |
| 1 Dec 2026 | A verified listing stays free permanently. Management modules are paid. New organisations get a time-limited trial with all modules, then a plan by active-student count using `max_students`. Tier sizes and trial length are placeholders until validated with pilot schools. | Fixed module bundles, or student-count tiers. | Tahir |
| 1 Dec 2026 | Pricing model is per student per month with a minimum, plus a price lock for founding schools. Rupee amounts are set later after talking to pilot schools. | Flat plan prices, or per-student pricing. | Tahir |
| 1 Dec 2026 | Grace period is 14 days. During grace, modules are read-only except attendance and fee receipting, which stay writable. Data is never deleted and the public listing is unaffected. Reminders go out 7 days before expiry, on the day, and 7 days after. | Fully read-only grace, or keep core daily operations writable. | Tahir |
| 1 Dec 2026 | Production runs on a VPS (Ubuntu 24.04) with MySQL 8.4 as the production engine, daily off-server backups with a practised restore, a staging site before the DNS cutover, a real SMTP provider, error monitoring and a scripted deploy. | Hosting laptop, shared hosting, or VPS. | Tahir |

## Additions to `docs/ORDER.md`

| Step | Task | Why this order |
|---|---|---|
| 7 | R32 student discounts at charge creation | Closes the gap where charges ignore discounts, before finance reports depend on them |
| 8 | R35 per-branch legacy billing freeze | Stops new data landing in the legacy tables |
| 9 | R33 grace-period policy | Small, independent of finance |
| 10 | R34 plan tiers and trial | Needs the grace policy and limits in place |
| In parallel | Deployment runbook and staging | Staging should exist before the DNS cutover |
| After R32 and R35 | Finance widgets, accountant dashboard, organisation owner overview, platform operations widgets | Unblocked by billing consolidation |
| Later | OTP and phone-only registration | Deferred by Tahir |
