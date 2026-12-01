# Production deployment runbook (VPS, Ubuntu 24.04)

Status: proposed, approved in principle by Tahir on 1 Dec 2026. Check each command against your server before running it. If production uses the existing PHP container, run `php artisan` and `composer` inside it.

## 1. Server

- Ubuntu 24.04 LTS VPS. Start with 2 vCPU and 4 GB RAM, then resize from real usage.
- SSH keys only, root login off, `ufw` open on 22, 80 and 443 only, `fail2ban`, unattended security upgrades.
- Packages: nginx, PHP 8.4 (fpm, mysql, mbstring, xml, curl, zip, intl, gd, bcmath), MySQL 8.4, Node 22.12 or newer, Composer, Supervisor, git.
- MySQL listens on localhost only. Create a dedicated database and user for the app. Never use root in `.env`.

## 2. Environment (`backend/.env`, never committed)

Set these for production. Keep secrets out of git, tests and logs.

- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` and the two public hostnames (`taleemfinder.pk`, `admin.taleemfinder.pk`)
- `SANCTUM_STATEFUL_DOMAINS` and `SESSION_DOMAIN` covering both hostnames
- `DB_CONNECTION=mysql` and the `DB_*` values
- `MAIL_*` for the SMTP provider (needed for claim emails and the R33 reminders)
- A queue driver with a worker, and the application key kept stable across deploys

## 3. Processes

- **Queue worker:** Supervisor program running `php artisan queue:work --tries=3 --max-time=3600`, restarted on each deploy.
- **Scheduler:** one cron line, `* * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1`.
- **Web:** nginx to PHP-FPM, with wildcard or per-school subdomain server blocks as configured for school sites (R15).

## 4. Deploy script

Run from the repository root on the server:

1. `git fetch && git checkout main && git pull --ff-only`
2. `cd backend && composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build` (the frontend must be rebuilt on every deploy)
4. `php artisan down`, then `php artisan migrate --force`
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
6. `php artisan queue:restart`, then `php artisan up`
7. Check `/api/health` and the public homepage.

Run the theme seeders listed in `docs/PROGRESS.md` once per new environment, not on every deploy.

## 5. Backups and restore

- Daily `mysqldump --single-transaction`, compressed and encrypted, copied off the server to object storage. Keep 7 daily, 4 weekly and 3 monthly copies.
- Also back up uploaded media.
- **Restore rehearsal (do once before launch, then quarterly):** restore the latest dump into a scratch database, point a staging copy at it, confirm `/api/health`, compare table row counts, and open a sample branch's students and finance overview.

## 6. Staging

- A separate database and hostname such as `staging.taleemfinder.pk`, blocked from search engines and password-protected.
- Deploy every change here first, run the manual acceptance scenarios, then deploy to production.
- Staging uses synthetic data only.

## 7. DNS cutover checklist

1. Lower DNS TTL a day before.
2. Verify the new origin end to end on staging, including both hosts and one school subdomain.
3. Verify the Ubuntu origin before disabling the Cloudflare redirect (R15).
4. Switch DNS. Keep the old origin untouched for at least a week.
5. Rollback is a DNS change back to the old origin. After new writes begin, take a backup before reverting so nothing is lost.

## 8. Monitoring

- An uptime check on `/api/health`.
- Error tracking or at least log alerts by email.
- Alerts for disk space and failed queue jobs.
