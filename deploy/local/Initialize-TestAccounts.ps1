[CmdletBinding()]
param(
    [ValidateSet('amine', 'urbancare-admin', 'urbancare-agent')]
    [string] $CopyPasswordFor
)

$ErrorActionPreference = 'Stop'
$accountFolder = Join-Path $env:LOCALAPPDATA 'UrbanCare'
$receipt = Join-Path $accountFolder 'test-accounts.clixml'

if ($CopyPasswordFor) {
    if (!(Test-Path -LiteralPath $receipt)) { throw 'The encrypted credential file is missing.' }
    $credential = Import-Clixml -LiteralPath $receipt | Where-Object UserName -eq $CopyPasswordFor
    if (!$credential) { throw 'This account is missing from the encrypted credential file.' }
    $credential.GetNetworkCredential().Password | Set-Clipboard
    Write-Output "Copied the temporary password for $CopyPasswordFor to the clipboard."
    return
}

if (Test-Path -LiteralPath $receipt) {
    Write-Output 'An encrypted test-account receipt already exists. No accounts were changed.'
    return
}

$roles = [ordered]@{
    'amine' = 'declarant'
    'urbancare-admin' = 'admin'
    'urbancare-agent' = 'agent'
}
$rng = [Security.Cryptography.RandomNumberGenerator]::Create()
try {
    $accounts = foreach ($username in $roles.Keys) {
        $bytes = New-Object byte[] 24
        $rng.GetBytes($bytes)
        $temporaryPassword = 'Uc7!' + [Convert]::ToBase64String($bytes)
        [pscustomobject]@{
            username = $username
            email = "$username@example.test"
            role = $roles[$username]
            password = $temporaryPassword
        }
    }
} finally {
    $rng.Dispose()
}

New-Item -ItemType Directory -Path $accountFolder -Force | Out-Null
$pendingReceipt = Join-Path $accountFolder ('pending-' + [Guid]::NewGuid().ToString('n') + '.clixml')
$credentials = foreach ($account in $accounts) {
    [pscredential]::new($account.username, (ConvertTo-SecureString -String $account.password -AsPlainText -Force))
}
$credentials | Export-Clixml -LiteralPath $pendingReceipt -NoClobber

$payload = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes((ConvertTo-Json -InputObject $accounts -Compress)))
$provision = @'
<?php
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

try {
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    if (getenv('URBANCARE_SERVICE') !== 'main'
        || config('database.connections.mysql.host') !== 'mysql'
        || config('database.connections.mysql.database') !== 'urbancare') {
        throw new RuntimeException('Unexpected database target.');
    }

    $accounts = json_decode(base64_decode('__CREDENTIAL_PAYLOAD__'), true, flags: JSON_THROW_ON_ERROR);
    DB::transaction(function () use ($accounts): void {
        $conflicts = User::query()
            ->whereIn('username', array_column($accounts, 'username'))
            ->orWhereIn('email', array_column($accounts, 'email'))
            ->pluck('email');

        if ($conflicts->isNotEmpty()) {
            fwrite(STDERR, 'Existing accounts match: '.$conflicts->implode(', ').PHP_EOL);
            throw new RuntimeException('An account already exists.');
        }

        $department = Department::query()->active()->oldest('id')->value('id');
        foreach ($accounts as $account) {
            $user = new User();
            $user->forceFill($account + [
                'name' => $account['username'],
                'is_active' => true,
                'locale' => 'fr',
                'department_id' => $account['role'] === 'agent' ? $department : null,
                'password_change_required' => true,
            ])->save();
        }
    });
} catch (Throwable $error) {
    fwrite(STDERR, 'Test account provisioning stopped ('.get_class($error).').'.PHP_EOL);
    exit(1);
}
'@

$composeFile = Join-Path $PSScriptRoot 'compose.yml'
$provision.Replace('__CREDENTIAL_PAYLOAD__', $payload) | & docker compose -f $composeFile exec -T main php
if ($LASTEXITCODE -ne 0) {
    throw "Could not confirm provisioning. The encrypted recovery file is $pendingReceipt."
}

Move-Item -LiteralPath $pendingReceipt -Destination $receipt
Write-Output "Created three test accounts. Encrypted credentials: $receipt"
