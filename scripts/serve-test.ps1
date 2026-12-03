param(
    [string]$Php = "C:\xampp\php\php.exe",
    [string]$MysqlBin = "C:\xampp\mysql\bin",
    [string]$Port = "8000",
    [string]$DbPort = "3307"
)

# Starts the local test server for SkillSphere Nepal and exposes it with a
# free Cloudflare quick tunnel (global HTTPS URL). No account is required.
# Usage (from the project folder):
#   powershell -ExecutionPolicy Bypass -File .\scripts\serve-test.ps1

$ErrorActionPreference = "Stop"
$projectRoot = Split-Path -Parent $PSScriptRoot
$privateDir = Join-Path $projectRoot "private"
$phpLog = Join-Path $privateDir "php-server.log"
$phpErr = Join-Path $privateDir "php-server.err.log"
$cfLog = Join-Path $privateDir "cf-tunnel.err.log"
$cfExe = Join-Path $privateDir "cloudflared.exe"

# 1. Make sure MariaDB is listening on the configured database port.
if (-not (Get-NetTCPConnection -LocalPort $DbPort -State Listen -ErrorAction SilentlyContinue)) {
    Write-Host "Starting MariaDB on port $DbPort ..."
    Start-Process -FilePath (Join-Path $MysqlBin "mysqld.exe") -WorkingDirectory $MysqlBin -WindowStyle Hidden
    $ready = $false
    for ($i = 0; $i -lt 30; $i++) {
        Start-Sleep -Seconds 1
        if (Get-NetTCPConnection -LocalPort $DbPort -State Listen -ErrorAction SilentlyContinue) { $ready = $true; break }
    }
    if (-not $ready) { throw "MariaDB did not start on port $DbPort. Check the MySQL error log." }
    Write-Host "MariaDB is ready on port $DbPort."
} else {
    Write-Host "MariaDB already running on port $DbPort."
}

# 2. Start the PHP development server with DB_PORT set so the app uses the
#    right database (XAMPP MariaDB listens on 3307 in this setup).
if (-not (Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)) {
    Write-Host "Starting PHP dev server on http://127.0.0.1:$Port ..."
    $env:DB_PORT = $DbPort
    Start-Process -FilePath $Php `
        -ArgumentList "-S", "127.0.0.1:$Port", "-t", ".", "router.php" `
        -WorkingDirectory $projectRoot -WindowStyle Hidden `
        -RedirectStandardOutput $phpLog -RedirectStandardError $phpErr
    Start-Sleep -Seconds 3
} else {
    Write-Host "PHP dev server already running on port $Port."
}

# 3. Start a Cloudflare quick tunnel for a global test URL.
if (-not (Test-Path $cfExe)) {
    Write-Host "Downloading cloudflared ..."
    Invoke-WebRequest -Uri "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe" -OutFile $cfExe -UseBasicParsing
}
if (-not (Get-Process cloudflared -ErrorAction SilentlyContinue)) {
    Write-Host "Starting Cloudflare tunnel ..."
    Start-Process -FilePath $cfExe `
        -ArgumentList "tunnel", "--url", "http://127.0.0.1:$Port", "--no-autoupdate" `
        -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $privateDir "cf-tunnel.log") -RedirectStandardError $cfLog
    Start-Sleep -Seconds 12
}

Write-Host ""
Write-Host "Local URL:      http://127.0.0.1:$Port"
$publicUrl = Get-Content $cfLog -ErrorAction SilentlyContinue | Select-String -Pattern "https://[a-z0-9-]+\.trycloudflare\.com" | Select-Object -Last 1
if ($publicUrl) {
    Write-Host ("Global test URL: " + $publicUrl.Matches[0].Value)
} else {
    Write-Host "Global test URL: (still starting - check private\cf-tunnel.err.log)"
}
Write-Host ""
Write-Host "To stop the test server later:"
Write-Host "  Stop-Process -Name cloudflared -Force;  Get-Process php,mysqld | Stop-Process -Force"
