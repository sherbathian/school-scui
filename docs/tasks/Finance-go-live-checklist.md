# Finance go-live checklist: clean start (no old data to carry over)

Branch id: ________    Business start date: ____-__-__ (agreed date in Asia/Karachi)    Done by: ________

Why this is simple: the application is new, nothing real is in the old billing screens, so nothing is carried over. Use this checklist only after confirming the branch has no real fees in legacy billing. If real payments or outstanding dues exist, stop and reconcile them before proceeding.

## 0. Before you start (10 minutes)

- [ ] Confirm nothing real is in the old billing screens (test entries are fine; they stay as an archive and do not appear in the new reports).
- [ ] Take a database backup and keep it somewhere off the server.
- [ ] Confirm production runs the latest main (it must include the per-branch finance switches, the legacy billing freeze and the cutover check). On the server: `git log --oneline -1`, `php artisan migrate --force`, rebuild the frontend if it has not been done since the last release, refresh the config cache.
- [ ] Pause fee charges and receipt entry for the branch until step 6.

## 1. Server settings (read-only finance first)

These are server-wide settings. Check the effect on every branch with Finance posting enabled and the configured pilot branch before changing the global write flag. Keep the server’s `.env` private.

```
APP_ENV=production
FINANCE_OPERATIONAL_ENABLED=true
FINANCE_OPERATIONAL_CURRENCY=PKR
FINANCE_OPERATIONAL_WRITES_ENABLED=false
```

- [ ] `FINANCE_OPERATIONAL_CURRENCY` must be exactly `PKR`. If it is missing, finance stays switched off for every branch.
- [ ] Check `FINANCE_OPERATIONAL_BRANCH_ID`. If it is set to this branch, that branch is the legacy "pilot" branch and finance applies to it without the module switches. That is fine; steps 2 and 5 then only matter for other branches.
- [ ] Leave `FINANCE_PILOT_READER` alone (default `legacy`, a recovery switch).
- [ ] `php artisan config:clear` then `php artisan config:cache`.

## 2. Turn on Finance for the branch (platform admin)

- [ ] Branch modules: switch **Finance** on for the branch (this is the read-only level). Leave **Finance posting** off for now.

## 3. Enable posting for the setup window

- [ ] Keep charge and receipt entry paused. In Branch modules, switch **Finance posting** on for the branch (the configured pilot can use its existing access).
- [ ] Set `FINANCE_OPERATIONAL_WRITES_ENABLED=true` and rebuild the config cache. Saving the timezone and opening the period require posting access.
- [ ] Legacy billing writes are now blocked for the branch. Keep staff out of fee entry until step 6.

## 4. Configure accounting (Branch Admin → Branch Operations → Finance → Accounting periods)

- [ ] Save `Asia/Karachi` in **Branch timezone**.
- [ ] Open the accounting period covering the agreed start date.

## 5. Safety check (read-only; changes nothing, prints no names)

On the server, from the Laravel backend:

```
php artisan finance:cutover-check <branch id> --cutover=<start date>
```

- [ ] Resolve every BLOCKER and rerun the check. Resume fee entry only after it reports READY.
- [ ] A BLOCKER about **unjournaled charges** means test charges were created before finance was on. Do not use them for real fees. Add `--list` to see up to 50 charge ids.
- [ ] WARNs about legacy invoices or test receipts are acceptable if they are only test entries. Write one line in `docs/DECISIONS.md` that they are ignored.
- [ ] The overlap line says "unverified" without a mapping evidence file. That is acceptable with no real old data.

## 6. First real data, in this order

- [ ] If the school has real cash or bank money to carry forward, post opening balances once before the first charge or receipt. Otherwise start at zero.
- [ ] Tell staff to use the new Finance and fee screens only.

- [ ] Create the fee structure and fee types.
- [ ] Assign the real charges (these are the first journal entries).
- [ ] Open a challan and check the amounts.
- [ ] Record one small receipt. Check three things: the challan's remaining balance drops by exactly that amount; the journal entry balances (cash debited, receivables credited); the Finance overview shows it.
- [ ] If that receipt was only a test, reverse it and check the balances come back exactly.
- [ ] Open **Overdue balances** and compare one student's row with their challan.

## 7. If something goes wrong

- Pause fee entry for the affected branch. For a module-controlled branch, turn off **Finance posting** to stop writes. For the configured pilot, turning off `FINANCE_OPERATIONAL_WRITES_ENABLED` and refreshing the config cache stops writes for all branches. Finance stays readable and the ledger history is retained. Keep fee entry paused while investigating, even if legacy billing becomes writable again.
- If real receipts were already posted before you roll back, stop and ask before doing anything else.

## 8. Afterwards

- [ ] Note the go-live date and the accounting timezone in `docs/DECISIONS.md`.
- [ ] Each month: open the next accounting period before the first posting of the month.
- [ ] Optional tidy-up later: remove `FINANCE_OPERATIONAL_BRANCH_ID` once every branch is controlled by the module switches.
