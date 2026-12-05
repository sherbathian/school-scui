# Backup and restore procedure: database and stored files

Applies to the Schoolhouse and TaleemFinder production server. Verify the active database connection and storage mounts before using the script. For a Docker deployment, run the dump from an approved client that can reach the production database and set `APP_DIR` to the mounted application data path. Never put passwords, `.env` contents or the private backup key in chat, in email or in the repository.

## 1. What must be backed up

| Item | Where it is | Why | Sensitivity |
| --- | --- | --- | --- |
| Database | MySQL (or the SQLite file if production still uses SQLite: check `DB_CONNECTION` in `.env`) | Everything: schools, students, fees, journal, exams, marks, releases, audit | High: children's data, guardian details, finance |
| Private files | `backend/storage/app/private` | Student photos, B-Form documents, guardian ID documents, resource files | Very high: children's and parents' identity documents |
| Public files | `backend/storage/app/public` | Listing logos and gallery images | Low |
| `.env` and keys | `backend/.env` on the server | Database password, app key, mail app password | Very high |
| Server config | nginx or Apache site files, cron, Supervisor, PHP settings | Rebuilding the server | Medium |
| Code | GitHub (`sherbathian/school-scui`) | Already versioned: no server backup needed | Low |

Keep `.env` out of the data backups. Store a copy of it in a password manager and note which mail app password and which database user it contains.

Not covered by these backups, so record them somewhere safe: DNS and Cloudflare settings, the domain registration, the Gmail account and its app passwords, and the GitHub account.

## 2. The rules

- **3-2-1:** three copies (the live data plus two backups), on two different places, with at least one off the server and ideally with a different provider or region.
- **Encrypt every backup before it leaves the server.** The files and database hold children's identity documents. Use a public key on the server so that someone who steals the server cannot decrypt old backups. Keep the private key offline in two places (a password manager and a printed or USB copy). Without the private key the backups are useless, so test restoring with it.
- **Take a manual database dump before every deployment that runs migrations.**
- **A backup that has never been restored is not a backup.** Do a restore rehearsal before launch and every quarter.
- **Alert on failure.** Someone must be told if no new backup appears in 26 hours.
- A provider's whole-disk backup feature (for example Linode Backups) is a useful extra layer, but it does not replace these file-level, encrypted, off-server backups.

## 3. One-time setup

1. On a trusted machine (not the server), install `age` and run `age-keygen -o backup-key.txt`. It prints a public key starting with `age1`. Put the public key on the server. Store `backup-key.txt` in a password manager and keep one offline copy.
2. On the server install `age`, `rclone` and `gzip`, create a restricted folder `/var/backups/schoolhouse` (owner root, mode 700), and configure an rclone remote to your off-server storage (object storage on another provider or a second server): `rclone config`.
3. MySQL only: create a backup-only database user and keep its password in `/root/.backup.my.cnf` (mode 600), never on the command line:

```sql
CREATE USER 'backup'@'localhost' IDENTIFIED BY '<long random password>';
GRANT SELECT, SHOW VIEW, TRIGGER, EVENT, LOCK TABLES ON schoolhouse.* TO 'backup'@'localhost';
```

```ini
# /root/.backup.my.cnf (chmod 600)
[client]
user=backup
password=<the same password>
```

## 4. The backup script

Save as `/usr/local/bin/schoolhouse-backup.sh`, make it executable (`chmod 700`). Adjust `APP_DIR`, `DB_NAME`, `REMOTE` and the public key. Use a maintenance window when a matching snapshot of database rows and uploaded files is required.

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 077

APP_DIR=/var/www/schoolhouse/backend
DB_NAME=schoolhouse
BACKUP_DIR=/var/backups/schoolhouse
REMOTE=remote:schoolhouse-backups
AGE_RECIPIENT="age1REPLACE_WITH_YOUR_PUBLIC_KEY"
STAMP=$(date -u +%Y%m%d-%H%M%S)

mkdir -p "$BACKUP_DIR"
SNAPSHOT=$(mktemp -d "$BACKUP_DIR/.pending-$STAMP.XXXXXX")
trap 'rm -rf -- "$SNAPSHOT"' EXIT
DB_OUT="$SNAPSHOT/db-$STAMP.sql.gz.age"
FILES_OUT="$SNAPSHOT/files-$STAMP.tar.gz.age"

# 1. Database (MySQL)
mysqldump --defaults-extra-file=/root/.backup.my.cnf \
  --single-transaction --quick --triggers --events --no-tablespaces \
  --default-character-set=utf8mb4 "$DB_NAME" \
  | gzip -9 | age -r "$AGE_RECIPIENT" > "$DB_OUT"

# SQLite alternative: replace the MySQL block above with these commands.
# DB_OUT="$SNAPSHOT/db-$STAMP.sqlite.gz.age"
# sqlite3 "$APP_DIR/database/database.sqlite" ".backup '$SNAPSHOT/database.sqlite'"
# gzip -9 < "$SNAPSHOT/database.sqlite" | age -r "$AGE_RECIPIENT" > "$DB_OUT"
# rm -f "$SNAPSHOT/database.sqlite"

# 2. Stored files (private and public)
tar -C "$APP_DIR/storage/app" -czf - private public \
  | age -r "$AGE_RECIPIENT" > "$FILES_OUT"

# 3. Write the checksum manifest and keep the completed local snapshot.
( cd "$SNAPSHOT" && sha256sum "${DB_OUT##*/}" "${FILES_OUT##*/}" > "sums-$STAMP.txt" )
mv "$SNAPSHOT" "$BACKUP_DIR/$STAMP"
SNAPSHOT="$BACKUP_DIR/$STAMP"
trap - EXIT

# 4. Upload and verify each complete snapshot.
upload_snapshot() {
  rclone copy "$SNAPSHOT" "$REMOTE/$1/$STAMP"
  rclone check --download "$SNAPSHOT" "$REMOTE/$1/$STAMP"
}
upload_snapshot daily
if [ "$(date -u +%u)" = "7" ]; then upload_snapshot weekly; fi
if [ "$(date -u +%d)" = "01" ]; then upload_snapshot monthly; fi

# 5. Configure retention separately after verifying the remote and its retention policy.

# 6. Tell a monitor it worked (optional: a health-check URL from a monitoring service)
# curl -fsS -m 10 --retry 3 "https://YOUR-MONITOR-URL/ping" > /dev/null
echo "backup ok $STAMP"
```

Schedule it (the server clock may not be Pakistan time; check with `date`). Daily at 02:30 server time:

```
30 2 * * * /usr/local/bin/schoolhouse-backup.sh >> /var/log/schoolhouse-backup.log 2>&1
```

During busy periods (fee collection, exam result release) consider running it more often, for example every 6 hours for the database.

## 5. Before each deployment

```
set -o pipefail
umask 077
mysqldump --defaults-extra-file=/root/.backup.my.cnf --single-transaction --quick \
  --triggers --events --no-tablespaces schoolhouse \
  | gzip -9 | age -r "$AGE_RECIPIENT" > /root/pre-deploy-$(date -u +%Y%m%d-%H%M%S).sql.gz.age
```

Use the configured public key and verify that the encrypted dump completed before migrating. Keep it in restricted storage and upload it to the approved off-server location.

## 6. Restore (rehearse on a scratch machine, never over live data to test)

1. Fetch all three files from one remote snapshot directory. In that directory verify the checksums: `sha256sum -c sums-<stamp>.txt`.
2. Create a new scratch database and decrypt into it. For SQLite, decrypt and gunzip into a new scratch SQLite file. For MySQL:
   ```
   age -d -i backup-key.txt db-<stamp>.sql.gz.age | gunzip | mysql -u root -p schoolhouse_restore
   ```
3. Create a restricted scratch folder, then restore the files into it: `age -d -i backup-key.txt files-<stamp>.tar.gz.age | tar -xz -C /tmp/restore-files`.
4. Point an isolated scratch copy of the app at the restored database and files. Disable the scheduler and use a non-delivering mail transport before starting it. Then check: the site loads, `/api/health` is OK, `php artisan migrate:status` shows no pending migrations, row counts for schools, students, fee charges, receipts, journal entries, exams and marks look right, a student photo and a listing logo open, and a finance overview balances.
5. Write down how long it took and anything that failed. Fix the script and repeat until it works cleanly.

A real disaster restore uses the same steps into a rebuilt server: restore the database, restore the two storage folders, put `.env` back from the password manager, run `php artisan config:cache`, and check as in step 4.

## 7. Monthly and quarterly routine

- Weekly: look at `/var/log/schoolhouse-backup.log` and confirm the newest remote backup is under 26 hours old and its size is sensible (not zero, not suddenly tiny).
- Quarterly and before launch: a full restore rehearsal as in section 6.
- When someone with access leaves: change the database, app and mail passwords, and rotate the backup key if they held it.
- Backups hold children's data: keep them on trusted storage only, never on personal laptops or shared drives, and remove expired snapshots under the approved retention policy. Verify that a recent off-server copy can be restored before pruning.

## 8. What this protects against

| Problem | How you recover |
| --- | --- |
| Server lost or corrupted | Rebuild the server, restore database and files, restore `.env` |
| Someone deleted records or files by mistake | Restore a recent backup into a scratch database and copy the missing rows or files back |
| A migration or release went wrong | Restore the pre-deployment dump after accounting for any writes made since it was taken |
| Ransomware or an intruder | Restore from the off-server copies; keep the remote credentials separate and, where your storage supports it, use versioning or object lock so old backups cannot be deleted from the server |
