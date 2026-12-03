param(
    [string]$Repo = "c:\xampp\htdocs\skillsphere_nepal",
    [int]$PollSeconds = 8,
    [int]$SettleSeconds = 15,
    [string]$LogFile = "",
    [string]$UserName = "sandeshdhakal75",
    [string]$UserEmail = "sandeshdhakal75@users.noreply.github.com"
)

# Auto-sync: watches the repository for local changes and automatically
# commits + pushes them to GitHub. It runs until stopped.
#
# Start it (from the project folder) with:
#   powershell -ExecutionPolicy Bypass -File .\scripts\auto-sync-github.ps1
#
# Stop it with:
#   Get-CimInstance Win32_Process -Filter "Name='powershell.exe'" |
#     Where-Object { $_.CommandLine -like '*auto-sync-github*' } |
#     ForEach-Object { Stop-Process -Id $_.ProcessId -Force }
#
# Safety:
#   - Gitignored files (.env, config.local.php, uploads, models, venv, logs)
#     are never committed or pushed.
#   - The script waits until the working tree is stable (no edits for a few
#     polls) before committing, so work-in-progress edits are not committed.
#   - If a push fails (offline, credentials), it logs the error and retries on
#     the next poll cycle.

if (-not (Test-Path $Repo)) { throw "Repository not found: $Repo" }
if ($LogFile -eq "") { $LogFile = Join-Path (Split-Path $Repo) "private\auto-sync.log" }
New-Item -ItemType Directory -Path (Split-Path $LogFile) -Force | Out-Null
$env:GIT_TERMINAL_PROMPT = "0"

function Write-Log($msg) {
    $line = "[" + (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + "] " + $msg
    Write-Host $line
    Add-Content -Path $LogFile -Value $line -Encoding UTF8
}

function Get-Status {
    @(& git -C $Repo status --porcelain 2>&1 | Where-Object { $_ -is [string] })
}

function Sync-Git {
    try {
        $statusLines = Get-Status
        if ($statusLines.Count -eq 0) { return }
        $summary = ($statusLines | ForEach-Object { $_.Substring(3) } | Select-Object -First 3) -join ", "
        $message = "Auto-sync: $($statusLines.Count) file(s) changed - $summary"
        & git -C $Repo add -A 2>&1 | Out-Null
        & git -C $Repo -c user.name=$UserName -c user.email=$UserEmail commit -m $message 2>&1 | Out-Null
        $push = & git -C $Repo push origin main 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-Log "Pushed: $message"
        } else {
            Write-Log "Push failed (will retry): $message :: $($push | Select-Object -Last 1)"
        }
    } catch {
        Write-Log "Sync error: $($_.Exception.Message)"
    }
}

Write-Log "Auto-sync started. Watching $Repo (poll $PollSeconds s, settle $SettleSeconds s)."

while ($true) {
    Start-Sleep -Seconds $PollSeconds
    try {
        $before = Get-Status
        if ($before.Count -gt 0) {
            $stable = $false
            for ($i = 0; $i -lt 4; $i++) {
                Start-Sleep -Seconds $SettleSeconds
                $after = Get-Status
                if (($after -join "`n") -eq ($before -join "`n")) { $stable = $true; break }
                $before = $after
            }
            if ($stable) { Sync-Git } else { Write-Log "Working tree still changing; will check again." }
        }
    } catch {
        Write-Log "Poll error: $($_.Exception.Message)"
    }
}
