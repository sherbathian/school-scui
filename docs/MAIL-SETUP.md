# Schoolhouse and TaleemFinder mail setup

Production uses the existing Gmail SMTP account. Set these values in the server's Laravel environment and keep its existing credentials.

```dotenv
APP_URL=https://taleemfinder.pk
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=your-existing-gmail-address
MAIL_PASSWORD=your-google-app-password
MAIL_FROM_ADDRESS=your-existing-gmail-address
MAIL_FROM_NAME="Schoolhouse"
```

Port 587 uses STARTTLS. For implicit TLS, use port 465 and `MAIL_SCHEME=smtps`. A Google app password is a separate credential for an app using a Google account with 2-Step Verification. Keep the real password in the server environment. Never commit it or paste it into chat. [Google app password guide](https://support.google.com/accounts/answer/185833)

After deploying, run `php artisan migrate --force`, then `php artisan config:cache`. TaleemFinder email headers use `APP_URL`. Schoolhouse reminders use the production admin sign-in route when the configured URL is a production portal.

Set `MAIL_MAILER=log` for local and test environments so no real recipients get email. Use synthetic addresses and keep log files private. Run `php artisan subscriptions:send-reminders --dry-run` to check eligible recipient counts without recording or sending reminders. The optional `--date=YYYY-MM-DD` uses a Karachi calendar date.

Ensure the application user runs Laravel's scheduler every minute, using the deployment's actual project and PHP paths.

```cron
* * * * * cd /path/to/school-scui/backend && php artisan schedule:run >> /dev/null 2>&1
```

Reminders run daily at 08:00 Asia/Karachi. Check Google's current sending limits for the sender account before enabling production reminders. A custom-domain sender can be considered later. [Gmail sending limits](https://support.google.com/mail/answer/22839) · [Google Workspace sending limits](https://support.google.com/a/answer/166852)
