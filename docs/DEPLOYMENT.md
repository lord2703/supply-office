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
  (for example Railway or Render), attach a volume mounted at the app's `storage` folder, or set
  `ATTACHMENT_STORE=database` to keep the PDFs in the database. Otherwise the PDFs will be lost.
- A way to run a command every minute (cron, or Windows Task Scheduler) for the daily backup

## 2. Production settings (`.env` on the server)

Set these as the host's environment variables, or in a `.env` file on the server
(never commit it):

```dotenv
APP_ENV=production
APP_DEBUG=false                 # also forced off whenever APP_ENV=production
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
LOG_LEVEL=warning               # debug details stay out of the production logs
TRUSTED_PROXIES=*               # behind the host's proxy; empty if reached directly
# FORCE_HTTPS defaults to true in production (HTTP is redirected to HTTPS)

BACKUP_KEEP_DAYS=14
BACKUP_PASSWORD=...             # encrypts the backup zips; store a copy in the password manager
# DB_DUMP_BINARY=/usr/bin/mysqldump   # only if mysqldump isn't on the PATH

SEED_ADMIN_PASSWORD=...         # first passwords of the admin and ccis accounts (db:seed);
SEED_CCIS_PASSWORD=...          # remove both lines once the accounts exist
```

**The database user:** create one just for this app (not `root`) with a strong, unique password,
allowed only from the app server, with rights on this database only:

```sql
CREATE USER 'supply_app'@'localhost' IDENTIFIED BY 'a-long-random-password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES,
      LOCK TABLES, SHOW VIEW, TRIGGER ON supply_office.* TO 'supply_app'@'localhost';
```

(`CREATE`, `ALTER`, `DROP` and `INDEX` are needed by `php artisan migrate`; `LOCK TABLES`, `SHOW VIEW`
and `TRIGGER` by the backup.) Don't open the database port (3306) to the internet.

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

1. Sign in as `admin` with `SEED_ADMIN_PASSWORD` (if it wasn't set, `db:seed` printed a random
   password once — copy it then). Change it from Profile, do the same for `ccis`, and remove the
   `SEED_*` lines from `.env`. Running `db:seed` again never resets an existing account's password.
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

**Encryption:** with `BACKUP_PASSWORD` set, everything in the zip is encrypted (AES-256), so a copied
or stolen backup can't be read. Open it with [7-Zip](https://www.7-zip.org/) — Windows' built-in zip
viewer can't open encrypted zips. **Keep the password in the password manager**: without it the
backups can't be restored. The command says `encrypted` or `not encrypted` after each run.

**Schedule:** the backup runs every day at **1:00 AM**, provided the scheduler runs every minute:

- **Linux (cron):** `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- **Windows / Laragon (Task Scheduler):** create a task that runs every minute:
  program `C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64\php.exe`, arguments `artisan schedule:run`,
  start in `C:\laragon\www\supply-office`.

Check that it works: `php artisan schedule:list` shows the next run; a new zip should appear in
`storage/app/backups` each day.

**Keep a copy elsewhere.** The backups are on the same machine as the system. Once a week copy the
newest zip to another place that the server can't reach or delete — for example a USB drive that is
unplugged afterwards, or the office's cloud drive (not a folder synced from the server). If the server
is lost or hacked, that copy is the one you restore.

## 6. Restoring from a backup (recovery)

1. `php artisan down`
2. Unzip the backup (with 7-Zip and the `BACKUP_PASSWORD` if it is encrypted;
   on Linux: `7z x backup-....zip`).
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

- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `LOG_LEVEL=warning`
- [ ] `APP_KEY` generated on the server (not copied from a development computer)
- [ ] HTTPS working and the certificate renews itself; `http://` redirects to `https://`
      (if it loops instead, `TRUSTED_PROXIES` doesn't include the host's proxy)
- [ ] The web server's document root is `public/`; directory listing is off
- [ ] These return 403 or 404: `https://your-domain/.env`, `https://your-domain/.git/config`
- [ ] An error page (e.g. `https://your-domain/no-such-page`) shows no file paths or code
- [ ] Database: own user (not `root`), strong password, port 3306 not reachable from outside;
      phpMyAdmin/Adminer removed or protected
- [ ] `storage/` and `bootstrap/cache/` are the only folders the web server can write to
- [ ] Seeded passwords changed and the `SEED_*` lines removed; no test accounts left
- [ ] `composer install --no-dev` used; `composer audit` shows no issues
- [ ] `BACKUP_PASSWORD` set and stored in the password manager; scheduler running; a backup
      created and an off-site copy made
- [ ] Checked with [securityheaders.com](https://securityheaders.com) and
      [SSL Labs](https://www.ssllabs.com/ssltest/) (grade A expected)
- [ ] The breach contact (section 10) is filled in

## 10. If there is a security incident

Examples: a password or the `.env` file leaked, a lost laptop that was signed in, strange entries in
the Activity Log, or data that was changed by someone who shouldn't have access.

**Breach contact** (fill in at handover):

| Role | Name | Contact |
|---|---|---|
| Person responsible for the system (Supply Office) | | |
| University Data Protection Officer (DPO) | | |
| Technical contact (developer / IT) | | |

### Step by step

1. **Contain.** If data is being changed or taken, take the site offline: `php artisan down`.
2. **Sign everyone out:** `php artisan sessions:revoke` (all sessions and "remember me" sign-ins).
3. **Change what may have leaked:**
   - *A user's password* — the admin sets a new one in Settings → Users (that user is signed out
     everywhere), or deactivates the account.
   - *`APP_KEY`* — run `php artisan key:generate --force`, then `php artisan config:cache`. Everyone
     is signed out; nothing in the database depends on the key, so no data is lost.
   - *Database password* — change it in MySQL
     (`ALTER USER 'supply_app'@'localhost' IDENTIFIED BY 'new-password';`), put it in `DB_PASSWORD`,
     then `php artisan config:cache`.
   - *`BACKUP_PASSWORD`* — set a new one; new backups use it, older zips still need the old one.
   - *Hosting, GitHub or e-mail accounts* — change those passwords and check that MFA is on.
4. **Find out what happened.** Admin → Activity Log (who did what, when, from which IP — it can be
   exported to CSV), the sign-in attempts and lockout alerts in the notifications, and
   `storage/logs/`. Save copies before anything is deleted.
5. **Repair.** Fix the cause, and if data was damaged restore the last clean backup (section 6).
   Then `php artisan up`.
6. **Report it (Data Privacy Act).** Tell the University's DPO right away. Under RA 10173 and NPC
   Circular 16-03, when personal data was (or may have been) accessed by someone not allowed to,
   and it could cause real harm to the people involved, the **National Privacy Commission must be
   notified within 72 hours** of finding out, and the affected people must be told too. The DPO
   decides and files the report; the developer provides what happened, what data, how many
   people, and what was done about it.
7. **Write it down** — date, what happened, what was done — and keep it with the system records.

## 11. Free demo hosting: Render + Neon

For demos and testing only, not for real office records. The app runs on Render from the
`Dockerfile` and `render.yaml`; the data and the uploaded PDFs are kept in a Neon PostgreSQL database
(1 GB on the free plan).

1. **Push the code** to the `main` branch on GitHub.
2. **Neon:** create a project at [neon.com](https://neon.com) in the **Singapore** region. Press
   **Connect**, turn **Connection pooling** off, and copy the connection string (`postgresql://...`).
3. **App key:** run `php artisan key:generate --show` on your computer and copy the whole line,
   including `base64:`.
4. **Render:** at [render.com](https://render.com) choose **New > Blueprint**, connect the GitHub
   repository, and fill in what it asks for:

   | Setting | Value |
   |---|---|
   | `APP_KEY` | The key from step 3 |
   | `DB_URL` | The connection string from step 2 |
   | `SEED_ADMIN_PASSWORD`, `SEED_CCIS_PASSWORD` | The first passwords of the two accounts |

5. Wait until the service is **Live**, then open its `onrender.com` address and sign in as `admin`
   and as `ccis`. The tables and accounts are created when the app starts.
6. Change both passwords from Profile, then delete the two `SEED_*` settings in Render.
7. Check that the **Activity Log** shows your own IP address. If everyone has the same one, the
   sign-in limits are shared by all users.

Every push to `main` deploys again and runs new migrations.

**Limits of the free plans**

- The app sleeps after 15 minutes without visitors; the next visit takes about a minute.
- There is no shell, and the daily backup does not run. `php artisan backup:run` does not support
  PostgreSQL; use `pg_dump` from your computer instead.
- The database starts empty. Records from a local SQLite or MySQL database are not copied.
