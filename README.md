# UrbanCare

UrbanCare is a civic reporting application for Morocco. Residents and visitors can report problems in public spaces with a photo and map location, then follow the municipal response. Agents handle assigned reports, and administrators review submissions, assign work, and monitor trends by neighborhood and category.

## Features and roles

| Role | What they can do |
| --- | --- |
| Reporter | Register, submit a categorized report with a description, photo, and map pin, follow its history, comment, and see the reason if it is rejected. |
| Agent | Open assigned reports across all categories, start work, post public updates or internal notes, and document resolution with details and photos. |
| Administrator | Validate or reject reports, assign them to a service or any active agent, and view neighborhood and category dashboards. |

New reports are private to their author and administrators until approval. Public visitors can browse approved reports and explore map pins with a summary and an initial photo when an administrator has cleared that photo for publication. Uploaded photos are re-encoded to remove their original filenames and embedded metadata from delivery. Staff notes and reporter messages stay private. Staff can choose to publish an update on an approved report. Reporters receive in-app notifications and local test emails for status changes. The report lifecycle uses **Received**, **Validated**, **In progress**, **Resolved**, and **Rejected**. Rejection requires a reason.

## Architecture

The local Docker deployment runs exactly three application services from the Laravel codebase.

| Service | Responsibility |
| --- | --- |
| Authentication | Registration, sign-in, password reset, profiles, and account management. |
| Main | Public site, maps, report submission and tracking, media delivery, notifications, and analytics. |
| Agent | Agent workspace, administrator report review, assignments, status changes, comments, and resolution photos. |

Nginx routes requests to the appropriate service. The services share a MySQL schema and session store. Main and Agent share a private photo volume. MySQL, Nginx, and Mailpit are supporting infrastructure. The stack uses Laravel 12, PHP 8.3 with Apache in Docker, Composer, MySQL 8.4, Blade, Vite, Leaflet with OpenStreetMap tiles, and Chart.js.

## Start on Windows

### Prerequisites

- A complete clone of this repository and Windows PowerShell.
- Docker Desktop with the Docker Compose plugin. Start Docker Desktop, wait for its engine to be ready, and use **Linux containers**.
- Internet access for the first build and for the OpenStreetMap basemap. Ports **8098** and **8099** must be available unless you configure alternatives.

Docker installs Composer and frontend dependencies inside the build. Host PHP, Composer, Node.js, Apache, XAMPP, and MySQL are only relevant to separate host-based workflows.

From the repository root, run the launcher in PowerShell, or double-click it in File Explorer.

```powershell
.\Start-UrbanCare-Docker.bat
```

On the first run, the launcher creates `deploy/local/.env` with unique local secrets. It builds the application images and waits for the stack to pass its health checks. The Main service applies database migrations at startup. Open the [application](http://127.0.0.1:8098/) and the [test email inbox](http://127.0.0.1:8099/).

### First-time catalog and accounts

Run these commands **once on a fresh Docker database** to load municipal services, cities, neighborhoods, categories, and settings. The catalog seeders can update matching rows, so keep them out of routine restarts.

```powershell
foreach ($seeder in 'DepartmentSeeder','CityAndNeighborhoodSeeder','CategorySeeder','SystemSettingSeeder') {
    docker compose -f deploy/local/compose.yml exec -T main php artisan db:seed --class=$seeder --no-interaction --force
    if ($LASTEXITCODE -ne 0) { throw "Catalog seeding failed for $seeder" }
}
docker compose -f deploy/local/compose.yml exec authentication php artisan urbancare:create-admin
```

The administrator command prompts for a password with hidden input. Sign in as the administrator and create an agent in **Utilisateurs & Agents**. Create a reporter through the public registration page. Password-reset and status emails appear in Mailpit.

For a local QA database, the optional `deploy/local/Initialize-TestAccounts.ps1` provisions one account per role with random temporary passwords and mandatory first-login password changes. It saves the credentials encrypted under the current Windows account and checks for existing accounts before writing. Run `Get-Help` on the script or pass `-CopyPasswordFor` with `amine`, `urbancare-admin`, or `urbancare-agent` to copy the corresponding password.

### Status, stop, and troubleshooting

```powershell
.\Start-UrbanCare-Docker.bat status
.\Start-UrbanCare-Docker.bat stop
docker compose -f deploy/local/compose.yml logs --tail=100 main gateway
```

Stopping keeps the named MySQL and photo volumes. Keep `deploy/local/.env` with those volumes. If a database volume exists and the local environment file is missing, recover the original file before starting. Fresh database credentials will not match the existing volume.

To change ports, add `URBANCARE_HTTP_PORT` and `URBANCARE_INBOX_PORT` to the ignored local environment file and restart with the launcher. It prints the actual published addresses. The local gateway and inbox listen on loopback only. Mailpit captures mail for testing. This Compose file is for local development and review.

The tracked `Start-UrbanCare.bat` is the earlier host-based launcher. It starts Artisan, Vite, and a queue worker and expects the root Laravel environment, installed host dependencies, and a separate database. The optional six-service prototype used during development is separate from the supported Docker stack.

## Run tests

The PHP test suite uses in-memory SQLite and an in-process mail transport. To run it on the host, install PHP 8.2 or newer with the extensions required by Composer and enable PDO SQLite and GD. Install Composer 2 and Node.js 22 with npm. Build the frontend assets before running the suite.

```powershell
composer install
if (!(Test-Path -LiteralPath '.env')) {
    Copy-Item -LiteralPath '.env.example' -Destination '.env'
    php artisan key:generate
}
npm ci
npm run build
php vendor/bin/phpunit --do-not-cache-result
```

For a workflow check, submit a report with a picture as the reporter. Confirm it is absent from the guest list and map. As an administrator, check the report text and location for personal data, validate it and assign it, then review the picture separately for identifying details before publishing it. As the agent, start work, add an internal note, upload a resolution photo, and close the report. Confirm it moves from active work to the closed history. Existing photos and comments start private on the public site after the publication migration. Submit a second report and check that rejection requires a reason visible to the author. Check the in-app notifications and Mailpit.

## Repository hygiene

Keep generated environment files, credential receipts, database dumps, uploads, and build output outside commits. The root `.env.example` is a configuration template. Use the release setup above to create fresh accounts and secrets.
