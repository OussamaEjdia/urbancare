$ErrorActionPreference = 'Stop'
$envFile = Join-Path $PSScriptRoot '.env'

if (Test-Path -LiteralPath $envFile) {
    Write-Output 'The deployment environment already exists.'
    exit
}

$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
function New-UrbanCareSecret {
    $bytes = New-Object byte[] 32
    $rng.GetBytes($bytes)
    [Convert]::ToBase64String($bytes)
}

try {
    $settings = @(
        ('URBANCARE_APP_KEY=base64:' + (New-UrbanCareSecret))
        ('URBANCARE_DB_PASSWORD=' + (New-UrbanCareSecret))
        ('URBANCARE_DB_ROOT_PASSWORD=' + (New-UrbanCareSecret))
    )
    $stream = [IO.File]::Open($envFile, [IO.FileMode]::CreateNew)
    try {
        $writer = [IO.StreamWriter]::new($stream)
        $writer.WriteLine(($settings -join "`n"))
        $writer.Dispose()
    } finally {
        $stream.Dispose()
    }
    Write-Output 'Created the private deployment environment.'
} finally {
    $rng.Dispose()
}
