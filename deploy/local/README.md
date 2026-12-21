# UrbanCare local Docker deployment

Run these PowerShell commands from the repository root with Docker Desktop running in Linux-containers mode.

```powershell
.\deploy\local\Initialize.ps1
docker compose -f deploy/local/compose.yml up --build --detach --wait
```

Open the [application](http://127.0.0.1:8098) and the [local test inbox](http://127.0.0.1:8099). The initialization script generates a private `deploy/local/.env` once. Keep it with the local volumes so existing database accounts and sessions can continue to work. The build context excludes local environment files and data.

For the complete fictional presentation dataset, account credentials, photo credits, and safe seed/reset commands, see [the presentation demo data guide](../../docs/presentation-demo-data.md).

## First-time setup

The main service applies migrations to the Compose database at startup. Load the municipal catalog into a fresh database, then create an administrator with the hidden password prompt.

```powershell
foreach ($seeder in 'DepartmentSeeder','CityAndNeighborhoodSeeder','CategorySeeder','SystemSettingSeeder') {
    docker compose -f deploy/local/compose.yml exec -T main php artisan db:seed --class=$seeder --no-interaction --force
    if ($LASTEXITCODE -ne 0) { throw "Seeding failed for $seeder" }
}
docker compose -f deploy/local/compose.yml exec authentication php artisan urbancare:create-admin
```

Register a reporter through the browser. Use the administrator workspace to create an agent and select their municipal department. Test emails, including password resets and status updates, are captured by Mailpit.

## Service responsibilities

| Application service | Routes and responsibilities |
| --- | --- |
| Authentication | Sign-up, sign-in, sign-out, password reset, profiles, and administrator account management |
| Main | Public reports and map, reporter workspace, private media delivery, notifications, reference data, and administrator statistics |
| Agent | Agent workspace and administrator report review, assignments, status changes, comments, and resolution photos |

Nginx routes one browser origin to the three Laravel containers. The application also checks route ownership inside each container. The containers share the Laravel codebase, session store, and MySQL schema. Report and resolution photos use the same private named volume in Main and Agent. This keeps existing foreign keys and status transactions intact and couples schema changes across deployments. Local mail uses the synchronous Laravel queue and internal SMTP. MySQL, Nginx, and Mailpit are infrastructure.

The Compose project uses the `urbancare-three` namespace and named volumes. It publishes only the application and inbox on loopback. The XAMPP database and report media are outside this deployment. The older six-API prototype under `microservices/` has a separate Compose file and launcher.

## Verify and stop

```powershell
docker compose -f deploy/local/compose.yml ps
php vendor/bin/phpunit --do-not-cache-result
docker compose -f deploy/local/compose.yml stop
```

Use `docker compose -f deploy/local/compose.yml up --detach --wait` to restart the existing containers. The database and photo volumes persist after stopping. To use different loopback ports, set `URBANCARE_HTTP_PORT` and `URBANCARE_INBOX_PORT` in the deployment environment and rerun Compose.
