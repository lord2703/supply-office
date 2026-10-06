# Supply Office – CCIS Procurement and Inventory System

A web system for the Supply Office of the University of Antique – Tario-Lim Memorial Campus and the
College of Computing and Information Sciences (CCIS). It handles the full supply process:

**Purchase Request (PR) → Purchase Order (PO) → delivery → Inspection & Acceptance (IAR) →
Requisition & Issue Slip (RIS) → receipt by CCIS**, together with the Supply Office inventory,
stock-out transactions, reports and an audit trail.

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
php artisan migrate --seed    # tables + the admin and ccis accounts + sample inventory
php artisan serve             # http://127.0.0.1:8000
```

### First sign-in

| Username | Password | Role |
|---|---|---|
| `admin` | `password` | Supply Office |
| `ccis`  | `password` | CCIS |

**Change both passwords right away** (Profile → Change Password). New passwords need at least
8 characters with letters and numbers.

## Everyday commands

| Command | What it does |
|---|---|
| `php artisan test` | Runs the automated tests (on a temporary in-memory database, never the real one) |
| `php artisan backup:run` | Backs up the database and uploaded PDFs to `storage/app/backups` |
| `php artisan schedule:run` | Runs scheduled tasks (the daily 1:00 AM backup); call it every minute — see the deployment guide |
| `composer audit` | Checks the PHP libraries for known security issues |
| `php artisan down` / `php artisan up` | Turns maintenance mode on / off |

## Environment settings (`.env`)

| Setting | Purpose |
|---|---|
| `APP_ENV` | `local` on your computer, `production` online |
| `APP_DEBUG` | `true` locally only; **must be `false` online** so error details are never shown |
| `APP_KEY` | Encryption key, created by `php artisan key:generate`; keep it secret |
| `APP_URL` | The address of the site |
| `APP_TIMEZONE` | `Asia/Manila` (default) |
| `DB_*` | Database connection |
| `SESSION_ENCRYPT` | `true`: session data is stored encrypted |
| `SESSION_SECURE_COOKIE` | Send the session cookie only over HTTPS (on by default in production) |
| `SESSION_LIFETIME` | Minutes of inactivity before signing out (default 120) |
| `LOG_STACK` | `daily`: one log file per day in `storage/logs`, kept 14 days (`LOG_DAILY_DAYS`) |
| `TRUSTED_PROXIES` | `*` behind a hosting proxy; empty when the app is reached directly |
| `DB_DUMP_BINARY` | Full path to `mysqldump` if it isn't on the PATH (used by backups) |
| `BACKUP_KEEP_DAYS` | Days of backups to keep (default 14) |

`.env` holds passwords and keys and is never committed (it is in `.gitignore`).

## Security features

Role-based access on every page, ownership checks on every record, CSRF protection, escaped output
(XSS protection), rate limits on sign-in and actions, an escalating sign-in lockout, a
Content-Security-Policy and other security headers, private file storage, hashed passwords,
encrypted sessions, an activity log of every action, and CSV exports protected against formula
injection.
