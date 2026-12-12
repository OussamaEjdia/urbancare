[CmdletBinding()]
param(
    [ValidateSet('start', 'stop', 'status', 'help')]
    [string] $Action = 'start'
)

$ErrorActionPreference = 'Stop'
$composeFile = Join-Path $PSScriptRoot 'compose.yml'
$environmentFile = Join-Path $PSScriptRoot '.env'

function Invoke-UrbanCareDocker {
    # Windows PowerShell can turn native stderr into terminating errors.
    $ErrorActionPreference = 'Continue'
    & docker @args
}

try {
    if ($Action -eq 'help') {
        Write-Output 'Start-UrbanCare-Docker.bat [start|status|stop]'
        Write-Output 'Start Docker Desktop in Linux container mode before using the launcher.'
        Write-Output 'See README.md for first-time catalog and account setup.'
        exit 0
    }

    if (!(Test-Path -LiteralPath $composeFile -PathType Leaf)) {
        throw 'deploy/local/compose.yml is missing. Use a complete checkout.'
    }
    if (!(Get-Command docker -CommandType Application -ErrorAction SilentlyContinue)) {
        throw 'Docker was not found on PATH. Install Docker Desktop, then reopen the terminal.'
    }

    Invoke-UrbanCareDocker compose version *> $null
    if ($LASTEXITCODE -ne 0) {
        throw 'Docker Compose is unavailable. Install or update Docker Desktop with the Compose plugin.'
    }

    $engine = Invoke-UrbanCareDocker info --format '{{.OSType}}' 2>$null
    if ($LASTEXITCODE -ne 0) {
        throw 'Docker is not reachable. Start Docker Desktop and wait for its engine to be ready.'
    }
    if ($engine -ne 'linux') {
        throw 'This stack uses Linux containers. Switch Docker Desktop to Linux containers.'
    }

    if (!(Test-Path -LiteralPath $environmentFile -PathType Leaf)) {
        if ($Action -ne 'start') {
            throw 'deploy/local/.env is missing. Use start for the first run.'
        }
        $project = if ($env:COMPOSE_PROJECT_NAME) { $env:COMPOSE_PROJECT_NAME } else { 'urbancare-three' }
        $existingDatabase = Invoke-UrbanCareDocker volume ls --quiet --filter "label=com.docker.compose.project=$project" --filter 'label=com.docker.compose.volume=mysql'
        if ($LASTEXITCODE -ne 0) { throw 'Could not check whether a Docker database volume already exists.' }
        if ($existingDatabase) {
            throw 'A Docker database already exists for this project. Restore its original deploy/local/.env before starting.'
        }
        & (Join-Path $PSScriptRoot 'Initialize.ps1')
    }

    $compose = @('compose', '--env-file', $environmentFile, '-f', $composeFile)
    Invoke-UrbanCareDocker @compose config --quiet *> $null
    if ($LASTEXITCODE -ne 0) {
        throw 'Compose configuration is invalid. Check deploy/local/.env against the configuration notes in README.md.'
    }

    if ($Action -eq 'status') {
        Invoke-UrbanCareDocker @compose ps
        exit $LASTEXITCODE
    }
    if ($Action -eq 'stop') {
        Invoke-UrbanCareDocker @compose stop
        if ($LASTEXITCODE -ne 0) { throw 'Docker Compose could not stop UrbanCare.' }
        Write-Output 'UrbanCare stopped. The database and photo volumes were kept.'
        exit 0
    }

    Write-Output 'Building and starting UrbanCare. The first run can take several minutes.'
    Invoke-UrbanCareDocker @compose up --build --detach --wait --wait-timeout 180
    if ($LASTEXITCODE -ne 0) {
        throw 'UrbanCare did not start. Check Docker Desktop, internet access, and the port and log instructions in README.md.'
    }

    $appPort = Invoke-UrbanCareDocker @compose port gateway 80
    if ($LASTEXITCODE -ne 0) { throw 'Could not find the published application port.' }
    $inboxPort = Invoke-UrbanCareDocker @compose port inbox 8025
    if ($LASTEXITCODE -ne 0) { throw 'Could not find the published test inbox port.' }
    $response = Invoke-WebRequest -Uri "http://$appPort/up" -TimeoutSec 10 -UseBasicParsing
    if ($response.StatusCode -ne 200) { throw 'The application health endpoint did not return HTTP 200.' }

    Write-Output "UrbanCare is ready at http://$appPort/"
    Write-Output "Mailpit is available at http://$inboxPort/"
    Write-Output 'On the first run, follow the catalog and administrator setup in README.md.'
} catch {
    [Console]::Error.WriteLine('ERROR: ' + $_.Exception.Message)
    exit 1
}
