# R33 · Grace-period policy

Status: Approved by Tahir on 1 Dec 2026. Depends on none. Frontend build: no. Part 1 implementation complete and in review. Part 2 pending.

## Goal

Set the default grace period to 14 days and keep attendance and fee receipting writable during grace, so a late renewal does not stop a school's daily work. Add expiry reminders in a second part.

## Approved policy

- Default grace is 14 days after a subscription ends, used when no explicit grace end date is set. Make the number a config value.
- During grace, enabled modules stay read-only except attendance writes and fee receipt posting and reversal, which remain writable. All other writes, including fee setup, student and staff changes, and website pages, stay blocked.
- Data is never deleted at any point. The public listing is never affected by subscription state.
- After grace ends, modules switch off as they do today, and data is retained.

## Part 1 (build and push first)

### Read

- `AGENTS.md`
- `backend/app/Services/BranchModules.php` (grace handling and the module read-only flag)
- `backend/app/Http/Controllers/Api/AttendanceController.php`
- `backend/app/Http/Controllers/Api/PostedFamilyReceiptController.php`

### Touch

- `backend/app/Services/BranchModules.php` (grace default and the writable exceptions)
- `backend/config/subscriptions.php` (new, one value: grace days)
- `backend/tests/Feature/GracePeriodPolicyTest.php` (new)
- `docs/PROGRESS.md` and `docs/DECISIONS.md`

### Tests first and acceptance

1. A subscription with no grace end date gets 14 days from its end date.
2. In grace, attendance writes and receipt posting and reversal succeed.
3. In grace, fee setup, student writes, staff writes and website writes are refused with the existing read-only message.
4. After grace, modules are off and nothing is deleted.
5. The free public listing is unaffected in every state.
6. Permission, branch and module checks still apply on direct requests.

## Part 2 (separate PR after Part 1)

Add a scheduled command that emails the organisation owner 7 days before expiry, on the day, and 7 days after. It uses the configured mail provider, sends each reminder once, and writes an audit event. The mail provider must be configured first (see the deployment runbook). If the mail setup needs a new dependency or setting, get approval before adding it.
