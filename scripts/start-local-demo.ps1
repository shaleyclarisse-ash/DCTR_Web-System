param([switch]$TestSuite, [switch]$ResetSamplePasswords, [ValidateRange(1,65535)][int]$WebPort = 8000)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot
Set-Location $root
$state = Join-Path $env:LOCALAPPDATA 'DCTR-Postgres17-Demo'
$data = Join-Path $state 'data'
$pgPort = 35473
$php = Join-Path $env:USERPROFILE '.config/herd/bin/php85/php.exe'
if (!(Test-Path $php)) { $php = (Get-Command php.exe).Source }
$pgCtl = Get-Command pg_ctl.exe -ErrorAction SilentlyContinue
if ($pgCtl) { $pg = Split-Path $pgCtl.Source } else {
    $pg = (Get-ChildItem "$env:TEMP/dctr-pg-*/package/native/bin/initdb.exe" | Select-Object -First 1).DirectoryName
}
if (!$pg -or ((& "$pg/pg_ctl.exe" --version) -notmatch ' 17\.')) { throw 'PostgreSQL 17 binaries are required.' }
New-Item -ItemType Directory -Force $state | Out-Null
function Get-DemoSecret($name) {
    $file = Join-Path $state "$name.dpapi"
    if (!(Test-Path $file)) {
        $bytes = New-Object byte[] 32
        $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
        try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
        ConvertTo-SecureString ([Convert]::ToBase64String($bytes)) -AsPlainText -Force | ConvertFrom-SecureString | Set-Content $file
    }
    ([PSCredential]::new('demo', (Get-Content $file | ConvertTo-SecureString))).GetNetworkCredential().Password
}
$env:DB_PASSWORD = Get-DemoSecret postgres
$env:APP_KEY = 'base64:' + (Get-DemoSecret laravel)
if (!(Test-Path "$data/PG_VERSION")) {
    $initialPassword = Join-Path $state ('init-' + [guid]::NewGuid())
    try {
        [IO.File]::WriteAllText($initialPassword, $env:DB_PASSWORD)
        & "$pg/initdb.exe" -D $data -U dctr_test "--pwfile=$initialPassword" -A scram-sha-256 -E UTF8 --locale=C
        if ($LASTEXITCODE) { throw 'Could not initialize demo cluster.' }
    } finally {
        if (Test-Path $initialPassword) { Remove-Item -LiteralPath $initialPassword }
    }
}
& "$pg/pg_ctl.exe" status -D $data | Out-Null
if ($LASTEXITCODE) {
    & "$pg/pg_ctl.exe" start -w -D $data -l "$state/postgres.log" -o "-h 127.0.0.1 -p $pgPort"
    if ($LASTEXITCODE) { throw 'Could not start isolated cluster.' }
}
$env:APP_ENV = 'localdemo'
$env:APP_URL = "http://127.0.0.1:$webPort"
$env:DB_CONNECTION = 'pgsql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = "$pgPort"
$env:DB_USERNAME = 'dctr_test'
$env:DB_DATABASE = 'dctr_local_demo'
$env:DB_URL = "pgsql://dctr_test:$([Uri]::EscapeDataString($env:DB_PASSWORD))@127.0.0.1:$pgPort/dctr_local_demo"
$env:DB_SSLMODE = 'disable'
$env:SESSION_COOKIE = 'dctr_local_demo'
$env:SESSION_DRIVER = 'database'
$env:CACHE_STORE = 'database'
$env:MAIL_MAILER = 'log'
$env:QUEUE_CONNECTION = 'sync'
$env:FILESYSTEM_DISK = 'local'
$env:LARAVEL_STORAGE_PATH = Join-Path $state storage
foreach ($dir in 'app/private','app/public','framework/views','framework/cache/data','framework/sessions','logs') {
    New-Item -ItemType Directory -Force (Join-Path $env:LARAVEL_STORAGE_PATH $dir) | Out-Null
}
if ($env:APP_CONFIG_CACHE -or (Test-Path bootstrap/cache/config.php)) { throw 'Use uncached configuration for the isolated demo.' }
& $php scripts/local-demo-fixtures.php prepare
if ($LASTEXITCODE) { throw 'Demo database preparation failed.' }
& $php artisan migrate --force --no-interaction
if ($LASTEXITCODE) { throw 'Demo migration failed.' }
$fixtureAction = if ($ResetSamplePasswords) { 'reset-sample-passwords' } else { 'seed' }
& $php scripts/local-demo-fixtures.php $fixtureAction
if ($LASTEXITCODE) { throw 'Demo fixture setup failed.' }
if ($TestSuite) {
    $env:DCTR_TEST_PG_PORT = "$pgPort"
    $env:DCTR_TEST_PG_PASSWORD = $env:DB_PASSWORD
    & $php scripts/test-postgres.php
    if ($LASTEXITCODE) { throw 'PostgreSQL regression suite failed.' }
}
$pidFile = Join-Path $state "server-$webPort.pid"
if (Test-Path $pidFile) {
    $previous = Get-CimInstance Win32_Process -Filter "ProcessId = $(Get-Content $pidFile)"
    if ($previous -and $previous.CommandLine -like "*127.0.0.1:$webPort*server.php*") {
        Write-Output "Local demo running at $env:APP_URL"; return
    }
}
$router = Join-Path $root 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
$server = Start-Process $php -ArgumentList "-S 127.0.0.1:$webPort `"$router`"" -WorkingDirectory "$root/public" -WindowStyle Hidden -RedirectStandardOutput "$state/web-$webPort.log" -RedirectStandardError "$state/web-$webPort-errors.log" -PassThru
Start-Sleep -Seconds 1
if ($server.HasExited) { throw "Web server failed to start. See $state/web-$webPort-errors.log." }
$server.Id | Set-Content $pidFile
Write-Output "Local demo running at $env:APP_URL"
