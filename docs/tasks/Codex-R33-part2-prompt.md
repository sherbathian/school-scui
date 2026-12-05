# Codex prompt: R33 Part 2, subscription reminder emails (and email branding)

Paste everything below the line into Codex. R33 Part 1 (PR #87), R34 and R35 are merged. Sending this is Tahir's approval of the policy and file list.

---

You are working on the Schoolhouse repo (sherbathian/school-scui).

Read AGENTS.md fully and follow it exactly. Do only R33 Part 2. Find the brief with ls docs/tasks | grep R33 (docs/tasks/R33-grace-period-policy.md, Part 2 section). Tahir approves the following on 5 Dec 2026.

## Context

Mail already works: the app sends the listing claim verification code through Gmail SMTP using an app password (taleemfinder.pk@gmail.com); MAIL_* are set in the server .env. Do not change mail credentials or add a provider. The received claim email showed two defects to fix as part of this task: the body is signed "Schoolhouse" although it is a TaleemFinder email, and its header link points to http://localhost:8000 because the production APP_URL is not set correctly (that second one is a server setting; document it, do not hard-code a URL).

## Approved policy

- **Command:** php artisan subscriptions:send-reminders with options --dry-run (prints counts of who would be emailed per reminder kind, sends nothing, writes nothing) and --date=YYYY-MM-DD (treat that date as today, for testing). Scheduled daily at 08:00 in the timezone Asia/Karachi (add the schedule entry in routes/console.php, with withoutOverlapping). Put the timezone in config/subscriptions.php as reminder_timezone, default Asia/Karachi.
- **Which subscriptions:** the latest subscription of each organisation (school group) with a non-null ends_at and status trial, active or grace. Skip cancelled or expired ones and subscriptions with no end date (the open-ended default plan). The comparison uses the date of ends_at in the reminder timezone.
- **Three reminders:** "before" 7 days before the end date, "due" on the end date, "after" 7 days after the end date (grace runs 14 days, so this is midway). Each reminder has a 3-day catch-up window: it is sent on its target date, or on either of the next two days if an earlier run failed, never later, and never twice.
- **Once only:** record each sent reminder in a new table subscription_reminders: school_subscription_id, kind (before, due, after), ends_on (the end date it was for), sent_at, recipient_count, timestamps, unique on (school_subscription_id, kind, ends_on). If the subscription is renewed (a new end date), reminders for the new date are sent again. Write the record only after the send succeeded.
- **Recipients:** the active owners of the organisation (users with the owner role in the school group) who have an email address. If there are none, send nothing, write no record, and print a warning in the command output with the organisation id. Send one message per owner, never one message with all addresses visible. Print and log only ids and counts, never email addresses, in command output and logs.
- **Failures:** a failed send for one owner or organisation must not stop the others. The command continues, exits non-zero at the end if anything failed, and writes no record for the failed one so the next run retries within the window. If at least one owner was emailed successfully, write the record with recipient_count of the successes.
- **Audit:** the brief asked for an audit event; the branch audit log is branch-scoped and these reminders are organisation-level, so the subscription_reminders table is the record. Add nothing to BranchAuditLog. Record this under Decisions.
- **Email content (plain and short, the wording is a draft for Tahir to review):** brand Schoolhouse. Subject lines: before: "Your Schoolhouse subscription ends in 7 days"; due: "Your Schoolhouse subscription ends today"; after: "Your Schoolhouse subscription has ended: renew to keep access". Body: the organisation name, the end date, what happens (during the 14-day grace period attendance and fee receipts still work and everything else is read-only; after grace the paid modules switch off; no data is deleted), the days of grace remaining where relevant, and how to renew: contact taleemfinder.pk@gmail.com or reply to the email, using the configured mail from address (do not hard-code it). A button or link to the admin sign-in using the admin host, built the same way the app builds admin URLs in production (find the existing helper or ConfigureProductionPortals constant; if there is none, stop and ask me). No marketing text, no personal data beyond the recipient's own first name if available.
- **Branding fix:** make the mail layout brand per notification. The claim verification email is branded TaleemFinder (greeting, signature "TaleemFinder", footer name), and the reminder emails are branded Schoolhouse. Implement the smallest way, for example publishing the Laravel mail views and passing a brand through MailMessage viewData with a default, or setting salutation and view data per notification. The mail header link must use the site URL appropriate to the brand through config (APP_URL for the app) and must never be hard-coded. Do not change the claim verification code logic, wording of the code line, expiry or subject.
- **Docs:** add docs/MAIL-SETUP.md: the MAIL_* settings for Gmail SMTP (host smtp.gmail.com, port 587 with TLS or 465), what an app password is and that the real password must never be committed or pasted into chat, that APP_URL must be set to https://taleemfinder.pk in production and the config cache refreshed, that local and test environments must use MAIL_MAILER=log so real people are never emailed, Google's daily sending limits for Gmail accounts (tell Tahir to check Google's current limits; do not state numbers as fact), and the later option of a custom domain sender.
- **Out of scope:** changing the mail provider or credentials, SMS or WhatsApp, reminders to anyone other than organisation owners, unsubscribe pages, marketing email, payment or renewal flows, plan changes, any UI, queue workers, legacy finance changes, OTP and phone-only registration.

## Approved files

- One migration named like create_subscription_reminders (new table only, restrictOnDelete or cascadeOnDelete as the subscription tables do, the unique index above, reversible).
- backend/app/Console/Commands/SendSubscriptionReminders.php (new), backend/app/Notifications/SubscriptionReminder.php (new), backend/app/Models/SubscriptionReminder.php (new)
- backend/routes/console.php (the schedule entry only), backend/config/subscriptions.php (reminder_timezone only)
- backend/app/Notifications/ListingClaimVerificationCode.php (branding only), and the published mail views under backend/resources/views/vendor/mail/ if you take that route
- backend/tests/Feature/SubscriptionRemindersTest.php (new) and a test for the claim email branding; update the existing claim verification tests only if the branding change requires it, keeping every assertion exact (no loosening, no deletion, no skips) and say which changed
- docs/MAIL-SETUP.md (new), docs/PROGRESS.md (R33 row: Part 2 added), docs/DECISIONS.md
If you need any other file, a package or a config change, stop and ask me.

## Do this

1. Read only the subscription tables and models, the existing notification and its tests, BranchModules grace handling (for how ends_at and grace_ends_at are used), the school group owner relation, and routes/console.php. Use grep -n and sed ranges.
2. Branch from current main: r33/subscription-reminders.
3. Test first (use Notification::fake and a fixed clock; synthetic data only). Failing tests for: each kind is sent on its target date to every active owner of the right organisation and no one else; one message per owner (no shared recipients); catch-up on the next two days after a failure but not on the third; never twice (second run and --date reruns send nothing and write nothing); renewal with a new end date sends again for the new date; the latest subscription only; cancelled, expired and open-ended subscriptions skipped; an organisation with no owners sends nothing and warns; a failing send for one owner or organisation does not stop the rest, exits non-zero, writes no record for the failed one and records only successes otherwise; --dry-run sends nothing and writes nothing; the timezone boundary (an end date near midnight UTC is judged in Asia/Karachi); the email text and subject per kind, grace days remaining, the admin link built from the production admin host rule and no hard-coded localhost; output and logs contain only ids and counts, never email addresses; the claim verification email is branded TaleemFinder with the same code, expiry and subject as before and the reminder email is branded Schoolhouse; the schedule entry exists with the right time and timezone; migration rollback and reapply on SQLite. One commit per behaviour.
4. Run targeted tests while working. Run the full suite once on SQLite before pushing; all tests must pass, none skipped. Frontend build: no. Run the new tests on MySQL if a disposable MySQL is available, otherwise say so.
5. Stop at about 500 changed lines, push what is coherent and report.
6. Push the branch and open a PR using .github/pull_request_template.md. Do not merge it.
7. Update the docs as above.
8. Final answer in the 12-line AGENTS.md format. In Tests, list what each new test covers and anything not covered; say plainly that no real email was sent. Under Risks, note that deployment needs php artisan migrate --force and no frontend rebuild, that the server needs the scheduler cron line and APP_URL set to https://taleemfinder.pk, that the email wording is a draft for Tahir to review, and that Gmail SMTP has daily sending limits.

Do not start any other task. No OTP work.
