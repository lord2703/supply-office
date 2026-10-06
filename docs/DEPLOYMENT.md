# Deployment, Backup and Maintenance Guide

How to put the system online, keep it backed up, restore it, and keep it up to date.

---

## 1. What the server needs

- PHP 8.3+ with `pdo_mysql`, `mbstring`, `openssl`, `intl`, `zip`
- Composer 2
- MySQL 8 (or MariaDB 10.6+) and its `mysqldump` tool (for backups)
- HTTPS (most hosts provide a free certificate that renews itself)
- **Persistent storage for `storage/`** — uploaded PDFs (`storage/app/private`), backups
  (`storage/app/backups`) and logs live there. On hosts whose file system is reset on every deploy
  (for example Railway or Render), attach a volume mounted at the app's `storage` folder, or the
  PDFs will be lost.
- A way to run a command every minute (cron, or Windows Task Scheduler) for the daily backup

## 2. Production settings (`.env` on the server)

Set these as the host's environment variables, or in a `.env` file on the server
(never commit it):

```dotenv
APP_ENV=production
APP_DEBUG=false                 # never true online: it would show error details
APP_KEY=base64:...              # php artisan key:generate --show
APP_URL=https://your-domain
APP_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...                 # a strong, unique password

SESSION_DRIVER=database
SESSION_ENCRYPT=true
# SESSION_SECURE_COOKIE defaults to true in production

LOG_STACK=daily
TRUSTED_PROXIES=*               # behind the host's proxy; empty if reached directly
BACKUP_KEEP_DAYS=14
# DB_DUMP_BINARY=/usr/bin/mysqldump   # only if mysqldump isn't on the PATH
```

| Environment | Purpose |
|---|---|
| Local (your computer, Laragon) | `APP_ENV=local`, `APP_DEBUG=true` — development and testing |
| Production (online) | The settings above |

## 3. First deployment

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate            # only if APP_KEY is empty
php artisan migrate --force
php artisan db:seed --force         # creates the admin and ccis accounts (first time only)
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Then:

1. Sign in as `admin` / `password` and **change the password immediately**; do the same for `ccis`
   (or create the real accounts and deactivate the sample ones).
2. Set the system name and institution in **Settings**.
3. Make sure `storage/` and `bootstrap/cache/` are writable by the web server.
4. Set up the scheduler (section 5).
5. Hand the admin account to the Supply Office in person or through a password manager — never by
   chat or e-mail in plain text — and have them change the password.

## 4. Deploying an update

1. **Back up first:** `php artisan backup:run`.
2. `php artisan down` (shows the maintenance page).
3. Get the new code (`git pull`).
4. `composer install --no-dev --optimize-autoloader`
5. `php artisan migrate --force`
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
7. `php artisan up`
8. Open the site and check the dashboard, Procurement and a print page.

### If the update fails (rollback)

1. `php artisan down`
2. Go back to the previous code: `git checkout <previous-commit>` and `composer install --no-dev`.
3. If the database was changed, restore the backup from step 1 (section 6).
4. `php artisan config:cache && php artisan up`

## 5. Backups

`php artisan backup:run` saves one zip in `storage/app/backups` containing:

- `database.sql` — the whole database
- `files/` — the uploaded Activity Design PDFs

Backups older than `BACKUP_KEEP_DAYS` (default 14) are deleted automatically.

**Schedule:** the backup runs every day at **1:00 AM**, provided the scheduler runs every minute:

- **Linux (cron):** `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- **Windows / Laragon (Task Scheduler):** create a task that runs every minute:
  program `C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64\php.exe`, arguments `artisan schedule:run`,
  start in `C:\laragon\www\supply-office`.

Check that it works: `php artisan schedule:list` shows the next run; a new zip should appear in
`storage/app/backups` each day.

**Keep a copy elsewhere.** The backups are on the same machine as the system. Once a week copy the
newest zip to another place (a USB drive or the office's cloud drive).

## 6. Restoring from a backup (recovery)

1. `php artisan down`
2. Unzip the backup.
3. Load the database (this replaces the current data):
   ```bash
   mysql -u USER -p DATABASE < database.sql
   ```
   On Laragon: `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -uroot supply_office < database.sql`
4. Copy `files/local/activity-attachments` to `storage/app/private/activity-attachments`
   (and `files/public/...` to `storage/app/public/...` if present).
5. `php artisan up`, then sign in and check a few records.

Test a restore now and then on a spare database, so you know the backups work.

## 7. Keeping it up to date

| When | What |
|---|---|
| Monthly | `composer audit` — lists libraries with known security issues |
| When `composer audit` reports something, or every few months | Back up, then `composer update`, then `php artisan test`, then deploy |
| Laravel / PHP security releases | Apply them the same way |
| Daily (automatic) | Backups |

## 8. Logs and monitoring

- Logs: `storage/logs/laravel-YYYY-MM-DD.log`, one file per day, kept 14 days.
- Health check: `GET /up` returns 200 when the app is running (usable by the host's uptime check).
- Security: **Activity Log** (every action) and the sign-in lockout alerts in the admin
  notifications.

## 9. Security checklist for going live

- [ ] `APP_DEBUG=false`, `APP_ENV=production`
- [ ] HTTPS working; the site redirects to HTTPS
- [ ] Default passwords changed
- [ ] `.env` not reachable from the web (the web root is `public/`)
- [ ] `TRUSTED_PROXIES` matches the hosting setup
- [ ] Scheduler running and a backup created
- [ ] `composer audit` shows no issues
