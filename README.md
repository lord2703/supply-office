# Supply Office – CCIS Procurement and Inventory System

A web system for the Supply Office of the University of Antique – Tario-Lim Memorial Campus and the
College of Computing and Information Sciences (CCIS). It handles the full supply process:

**Purchase Request (PR) → Purchase Order (PO) → delivery → Inspection & Acceptance (IAR) →
Requisition & Issue Slip (RIS) → receipt by CCIS**, together with the Supply Office inventory,
a stock ledger with a stock card per item, reports and an audit trail.

- **Admin (Supply Office):** approves requests and orders, sets costs, delivers, issues stock,
  manages inventory, users and settings, and reviews the activity log.
- **CCIS:** submits Purchase Requests and Activity Designs, raises POs, inspects deliveries,
  requests issues and confirms receipt.

## Documentation

| Document | For |
|---|---|
| [docs/USER_MANUAL.md](docs/USER_MANUAL.md) | Supply Office and CCIS users (includes the admin guide) |
| [docs/TECHNICAL.md](docs/TECHNICAL.md) | Architecture, requirements, database (ERD), data flow and flowcharts |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Putting the system online, backups, recovery and updates |
| [docs/UAT.md](docs/UAT.md) | User acceptance test script |

## Requirements

- PHP 8.3 or newer with the `pdo_mysql`, `mbstring`, `openssl`, `intl` and `zip` extensions
- Composer 2
- MySQL 8 (or MariaDB 10.6+)

On Windows, [Laragon](https://laragon.org/) provides all of these.

## Setup (local)

```bash
git clone https://github.com/lord2703/supply-office.git
cd supply-office
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Create an empty MySQL database (for example `supply_office`), set `DB_DATABASE`, `DB_USERNAME` and
`DB_PASSWORD` in `.env`, then:

```bash
php artisan migrate --seed    # tables + the admin and ccis accounts + the CCIS department
php artisan serve             # http://127.0.0.1:8000
```

### First sign-in

| Username | Password | Role |
|---|---|---|
| `admin` | `password` | Supply Office |
| `ccis`  | `password` | CCIS |

These are the development passwords. To choose others, set `SEED_ADMIN_PASSWORD` and
`SEED_CCIS_PASSWORD` in `.env` before seeding; in production, without them, a random password is
printed once instead. Seeding again never resets an existing account's password.

**Change both passwords right away** (Profile → Change Password). New passwords need at least
8 characters with letters and numbers, and may not be one known from data breaches (checked with
haveibeenpwned.com; only part of a hash is sent, never the password). Changing a password signs that
account out on every other device.

## Everyday commands

| Command | What it does |
|---|---|
| `php artisan test` | Runs the automated tests (on a temporary in-memory database, never the real one) |
| `php artisan backup:run` | Backs up the database and uploaded PDFs to `storage/app/backups` |
| `php artisan sessions:revoke` | Signs every user out on every device (for emergencies) |
| `php artisan schedule:run` | Runs scheduled tasks (the daily 1:00 AM backup); call it every minute — see the deployment guide |
| `composer audit` | Checks the PHP libraries for known security issues |
| `php artisan down` / `php artisan up` | Turns maintenance mode on / off |

## Environment settings (`.env`)

| Setting | Purpose |
|---|---|
| `APP_ENV` | `local` on your computer, `production` online |
| `APP_DEBUG` | `true` locally only; set it to `false` online. In production the detailed error screen stays off even if this is `true` by mistake, so visitors only see the plain error pages |
| `APP_KEY` | Encryption key, created by `php artisan key:generate`; keep it secret |
| `APP_URL` | The address of the site |
| `FORCE_HTTPS` | Redirect HTTP to HTTPS (on by default in production) |
| `APP_TIMEZONE` | `Asia/Manila` (default) |
| `DB_*` | Database connection |
| `ATTACHMENT_STORE` | Where uploaded PDFs are kept: `local` (default, the `storage` folder) or `database` (for hosts that erase uploaded files, such as Render's free plan) |
| `SESSION_ENCRYPT` | `true`: session data is stored encrypted |
| `SESSION_SECURE_COOKIE` | Send the session cookie only over HTTPS (on by default in production) |
| `SESSION_LIFETIME` | Minutes of inactivity before signing out (default 120) |
| `LOG_LEVEL` | `debug` locally, `warning` in production |
| `LOG_STACK` | `daily`: one log file per day in `storage/logs`, kept 14 days (`LOG_DAILY_DAYS`) |
| `TRUSTED_PROXIES` | `*` behind a hosting proxy; empty when the app is reached directly |
| `DB_DUMP_BINARY` | Full path to `mysqldump` if it isn't on the PATH (used by backups) |
| `BACKUP_KEEP_DAYS` | Days of backups to keep (default 14) |
| `BACKUP_PASSWORD` | Encrypts the backup zips (open them with 7-Zip); keep it in a password manager |
| `SEED_ADMIN_PASSWORD`, `SEED_CCIS_PASSWORD` | First passwords of the seeded accounts |

`.env` holds passwords and keys and is never committed (it is in `.gitignore`).

## Security features

Role-based access on every page, ownership checks on every record, CSRF protection, escaped output
(XSS protection), rate limits on sign-in and actions, an escalating sign-in lockout, a
Content-Security-Policy and other security headers, HTTPS redirect, private file storage, hashed
passwords checked against known data breaches, sign-out on other devices after a password change,
encrypted sessions and backups, an activity log of every action (including what changed on user
accounts), and CSV exports protected against formula injection. A test fails if a new page can be
opened without signing in. See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) §10 for what to do in a
security incident.
