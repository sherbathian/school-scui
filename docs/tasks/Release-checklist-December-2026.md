# Release checklist: everything merged since the last deployment

Run this on the production server (or have the server person run it). It covers the work merged up to PR #137: finance, exams, staff attendance, teaching assignments, timetable, guardian results, SEO, subscription reminders and the other directory changes. If you are unsure what is already deployed, `php artisan migrate:status` shows what is still pending; running the migrations is safe to repeat.

## 0. Before you start

- [ ] Take a database backup and copy the storage folders (see [Backup and restore procedure](Backup-and-restore-procedure.md)). Verify the checksum and off-server copy. Keep the backup until the release is confirmed good.
- [ ] Schedule it for a quiet time and tell staff.
- [ ] Note the current version: `git log --oneline -1`.

## 1. Deploy

From the repository root on the server. For Docker deployments, use the deployed PHP container for Artisan and the established Node build environment for frontend assets.

```
git fetch && git checkout main && git pull --ff-only
cd backend
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan down
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

- [ ] `public/robots.txt` must not exist on the server (the site now serves robots.txt from a route). If it does, delete it.
- [ ] Run the plan seeder once if you have not before: `php artisan db:seed --class=PlanTierSeeder`.
- [ ] Make sure the scheduler runs every minute (needed for the subscription reminders): `* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1`.
- [ ] Restart the queue worker if you run one.

## 2. Settings to check in the server `.env` (never paste its contents into chat)

- [ ] `APP_ENV=production`
- [ ] `APP_URL=https://taleemfinder.pk` (the verification email linked to localhost because this was wrong)
- [ ] Mail: `MAIL_MAILER=smtp`, the Gmail SMTP host and port, the sending address and the app password (see docs/MAIL-SETUP.md). Local and test machines must use `MAIL_MAILER=log`.
- [ ] Finance (only when you are ready for go-live, see Finance-go-live-checklist.md): `FINANCE_OPERATIONAL_ENABLED`, `FINANCE_OPERATIONAL_CURRENCY=PKR`, `FINANCE_OPERATIONAL_WRITES_ENABLED` (leave false until go-live).
- [ ] Optional: `SUBSCRIPTION_TRIAL_DAYS` (default 30) and `SUBSCRIPTION_GRACE_DAYS` (default 14).
- [ ] After any change: `php artisan config:clear && php artisan config:cache`.

## 3. What the migrations added (so you know what to look for)

| Migration | Adds |
| --- | --- |
| 2026_12_01 journal tables | Double-entry journal for finance |
| 2026_12_02 gross and discount | Gross, discount and net on fee charges |
| 2026_12_03 notices | Branch notices and their permissions |
| 2026_12_04 finance modules | Finance and Finance posting switches |
| 2026_12_05 staff attendance | Staff attendance records and permissions |
| 2026_12_06 to 12_08 exams | Exam setup, marks, result releases and permissions |
| 2026_12_09 guardian links | Verified guardian accounts linked to students |
| 2026_12_10 listing changes | Owner listing change requests for moderation |
| 2026_12_11 teaching assignments | Teacher assignments and class teachers |
| 2026_12_12 and 12_13 timetable | Periods, school days and timetable slots |
| 2026_12_14 subscription reminders | Record of reminder emails sent |

## 4. After deployment: modules and entitlement (platform admin)

- [ ] Branch modules for the pilot branch (IFS): Exams, Timetable and Notices show as available. If one shows as unavailable, add it to that organisation's plan in the plan admin.
- [ ] Keep Finance posting disabled until finance go-live. Finance can be enabled in read-only mode for branch preparation.
- [ ] Plans: Starter, Growth, Standard, Custom and Trial exist.

## 5. Smoke tests (use isolated test data, one pass per role)

Public site (no sign-in)
- [ ] `taleemfinder.pk/robots.txt` ends with the Sitemap line. `admin.taleemfinder.pk/robots.txt` shows `Disallow: /`.
- [ ] `/sitemap.xml` lists listings with dates.
- [ ] Share a listing link in WhatsApp and check the preview. Try the claim flow and check the email: signed TaleemFinder, link to taleemfinder.pk.

Branch Admin
- [ ] Notices: create and publish one.
- [ ] Staff attendance: save a register with a note containing an apostrophe, reload.
- [ ] Teaching assignments: assign a teacher to a subject in one class and a class teacher.
- [ ] Timetable: save school days and periods, fill one class timetable, try to book the same teacher in two classes in the same period (expect a refusal naming the other class), print the class timetable.
- [ ] Exams: create an exam, enter marks (include one absent and one blank), check grades and the Incomplete result, release a section, check the register locks and the report card banner changes, print a card as PDF, withdraw with a reason, correct a mark, release again as version 2.

Teacher account
- [ ] Sees only their own timetable and can print it.
- [ ] Can enter marks only for their assigned subject and class, and is refused for others.
- [ ] Cannot open the whole-section preview, release controls or other teachers' timetables.

Owner or group admin
- [ ] Can view exams, attendance, assignments and timetable, but all controls are read-only.

Student and guardian
- [ ] A student sees only their own released results.
- [ ] A linked guardian sees only their own children's released results. Revoke the link and confirm access ends immediately.

Platform
- [ ] Trial and grace: a test organisation with a subscription ending soon gets the right reminders (use `php artisan subscriptions:send-reminders --dry-run` first).

## 6. Rollback

- Code problem: `git checkout <previous commit>`, rebuild the frontend, refresh the caches, restore the pre-release database backup if a migration was the cause. Do not restore over live data without a plan, and never run `migrate:rollback` on production without a backup.
- Finance: set `FINANCE_OPERATIONAL_WRITES_ENABLED=false` and refresh the config cache.

## 7. Afterwards

- [ ] Record the deployment date and the commit in the deployment record.
- [ ] Do a restore rehearsal from the new backup within the first month.
