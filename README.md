# UrbanCare Maroc

**A smart-city reporting and municipal response platform for Moroccan communities.** UrbanCare connects residents with municipal teams through geolocated reports, transparent status tracking, operational dashboards, and a public issue map.

## What UrbanCare includes

- Public issue map and public report listings.
- Citizen accounts for submitting reports with a category, location, description, and photos, then following progress and notifications.
- Agent workspaces for handling assigned interventions and recording field work.
- Administrator tools for reviewing reports, assigning work, managing accounts and municipal reference data, and monitoring activity.
- National dashboards, filters, audit history, and CSV/PDF exports.
- French and Arabic interfaces, including right-to-left layout.
- Private report-photo storage and role-checked image delivery.

## Quick start on Windows

After completing the first-time setup below, start MySQL in XAMPP if this installation uses XAMPP, then double-click `Start-UrbanCare.bat` in the project folder. The launcher starts Laravel, Vite, and the queue worker, then opens <http://127.0.0.1:8000>.

Keep the three terminal windows open while using the app. Closing them stops the local services. If the browser reports a database connection error, start MySQL in XAMPP and refresh the page.

## Requirements

- PHP 8.2 or newer with the PDO driver for your database
- Composer
- Node.js and npm
- MySQL/MariaDB for a normal installation (the automated tests use SQLite in memory)

## First-time local installation

From the project folder in PowerShell:

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
php artisan key:generate
```

Create a MySQL or MariaDB database named `urbancare` (for XAMPP, use phpMyAdmin), then set `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env` to match your local database. The app needs PHP 8.2+, Composer, Node.js/npm, and MySQL/MariaDB. Do not replace or commit a working `.env` file.

Run migrations, local demo data, and install frontend dependencies:

```powershell
php artisan migrate --seed
npm install
```

To launch all local services, double-click `Start-UrbanCare.bat`. For manual startup, open three PowerShell terminals in the project folder and run one command in each:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

```powershell
npm run dev -- --host 127.0.0.1
```

```powershell
php artisan queue:work
```

Open <http://127.0.0.1:8000>. Leave all three processes running during development: Laravel serves requests, Vite updates CSS/JavaScript, and the queue worker handles queued notifications and emails.

`php artisan db:seed` creates sample cities, categories, demo accounts, and demonstration reports only when `APP_ENV` is `local` or `testing`. These credentials are for local demos only:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@urbancare.ma` | `UrbanCare@2026` |
| Agent | `voirie.agent@urbancare.ma` | `Agent@2026` |
| Citizen | `citoyen@urbancare.ma` | `Citoyen@2026` |

Never use those accounts in a deployed environment. In production, create the first administrator with `php artisan urbancare:create-admin`. The command asks for a unique email and password interactively.

## How to use UrbanCare

- **Public visitor:** browse the public map and published reports. Register or sign in to use a role-specific workspace.
- **Citizen:** submit an issue with its category, location, description, and evidence photos; track its status and municipal updates from the citizen dashboard; review notifications when the report changes.
- **Municipal agent:** open assigned interventions, review their details, update progress, and record resolution details and evidence from the agent workspace.
- **Administrator:** review incoming reports, validate or reject them, assign validated work to the responsible service, manage users and municipal reference data, monitor performance, and export report data.

## Project structure

| Path | Purpose |
|---|---|
| `app/` | Laravel controllers, models, services, policies, notifications, and application logic |
| `routes/` | Web and API route definitions |
| `database/migrations/` | Database schema changes |
| `database/seeders/` | Reference and local demonstration data |
| `resources/views/` | Blade pages and reusable UI components |
| `resources/css/` and `resources/js/` | Frontend styles, maps, charts, and interactions |
| `public/` | Web entry point and compiled frontend assets |
| `storage/app/private/` | Private report-photo storage; never publish or symlink this directory |

## Common development commands

```powershell
php artisan migrate                 # Apply new database migrations
php artisan db:seed                 # Add local/testing reference and demo data
php artisan route:list              # Inspect registered routes
php artisan test                    # Run automated tests
npm run build                       # Build production CSS and JavaScript
php artisan optimize:clear          # Clear Laravel caches
```

Edit PHP and Blade code in `app/` and `resources/views/`; edit styles and browser behavior in `resources/css/` and `resources/js/`. Keep Vite running to see frontend changes during development. Add schema changes as migrations instead of editing a live database manually.

## Production setup

1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, a unique `APP_KEY`, and production database credentials.
2. Install dependencies and build frontend assets: `composer install --no-dev --optimize-autoloader`, `npm ci`, and `npm run build`.
3. Run `php artisan migrate --force`.
4. Create an administrator with `php artisan urbancare:create-admin`.
5. Configure a real mail transport and run a queue worker continuously (`php artisan queue:work`).
6. Configure a shared cache store for multi-server installs so rate limits, cache, and Nominatim request pacing work across workers.

Do not run demo seeders in production. Report photos are stored in the private `report-photos` disk and served only through the authorized image route. If upgrading an existing installation that stored report photos on the public disk, run `php artisan urbancare:secure-report-images` once after deploying the update; review any missing-file warnings before removing old backups. Do not expose report photos by linking `storage/app/public` while old report photos remain there.

If another feature needs publicly served files, `php artisan storage:link` creates Laravel's standard public storage link. Report photos must remain on the private disk and must never be placed under that link.

## Email and maps

The example environment uses `MAIL_MAILER=log`, which records email instead of sending it. Configure the `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and `MAIL_FROM_*` values for your SMTP provider. Keep the queue worker running for queued report and assignment emails.

Map tiles are provided by OpenStreetMap with attribution displayed in the map. Geocoding uses local seeded cities/neighborhoods first and can query Nominatim for other locations. Set `GEOCODING_CONTACT_EMAIL` to a monitored address and retain the shared cache configuration so application workers pace external requests together. Geocoding falls back gracefully when Nominatim is unavailable or rate-limited.

## Tests and build

```powershell
php artisan test
npm run build
```

The test suite uses an in-memory SQLite database and refreshes the schema for each test. A successful frontend build writes production assets to `public/build`.

## Common issues

- **Database connection errors:** check the database service and the `DB_*` values in `.env`, then run `php artisan migrate`.
- **A blank page or missing CSS/JavaScript in development:** keep `npm run dev` running; for a production build run `npm run build`.
- **Queued email is not arriving:** verify SMTP settings, check `storage/logs/laravel.log`, and confirm `php artisan queue:work` is running.
- **Old report photos return 404 after upgrading:** run `php artisan urbancare:secure-report-images` and review its output.
- **Geocoding returns only local suggestions:** configure `GEOCODING_CONTACT_EMAIL`; remote lookup can also be temporarily paced or unavailable.
