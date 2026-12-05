<#
.SYNOPSIS
  Tradewind-backbone: pull, check for secrets, commit and push in one command.

.EXAMPLE
  .\scripts\git-sync.ps1 -Message "W2: HQ-Branch1 IPsec tunnels up"
  .\scripts\git-sync.ps1            # default message with today's date
  .\scripts\git-sync.ps1 -DryRun    # show what would be committed, change nothing
#>
param(
    [string]$Message = "Update $(Get-Date -Format 'yyyy-MM-dd HH:mm')",
    [switch]$DryRun
)

$ErrorActionPreference = 'Stop'
$repo = Split-Path -Parent $PSScriptRoot
Set-Location $repo
Write-Host "Repo: $repo" -ForegroundColor Cyan

# 1. Anything to do?
$changes = git status --porcelain
if (-not $changes) {
    Write-Host "Nothing to commit. Pulling only." -ForegroundColor Yellow
    git pull --rebase
    exit 0
}
Write-Host "`nChanged files:" -ForegroundColor Cyan
git status --short

# 2. Secret check (D025): forbidden file names
$badNames = $changes | ForEach-Object { $_.Substring(3) } |
    Where-Object { $_ -match '(?i)confidentiel|lab-passwords|\.env$|\.lic$|id_rsa|id_ed25519|\.key$|\.pem$' }
if ($badNames) {
    Write-Host "`nSTOP: these files look secret and must not be committed:" -ForegroundColor Red
    $badNames | ForEach-Object { Write-Host "  $_" -ForegroundColor Red }
    Write-Host "Move them to C:\ISO or add them to .gitignore, then run again." -ForegroundColor Red
    exit 1
}

# 3. Secret check (D025): forbidden content in the changes
git add -A
$diff = git diff --cached -U0 | Select-String -Pattern '^\+' | ForEach-Object { $_.Line }
$patterns = @(
    'set psksecret (?!<)\S+',          # real PSK instead of a <PLACEHOLDER>
    'set password (?!<|ENC )\S+',      # FortiGate cleartext password
    '(?i)secret\s*=\s*(?!<)\S+',       # strongSwan secret = ...
    '(?i)password\s*[:=]\s*(?!<)\S{4,}'
)
$hits = foreach ($p in $patterns) { $diff | Where-Object { $_ -match $p } }
if ($hits) {
    git reset --quiet
    Write-Host "`nSTOP: possible secret in the changes (nothing was committed):" -ForegroundColor Red
    $hits | Select-Object -First 10 | ForEach-Object { Write-Host "  $_" -ForegroundColor Red }
    Write-Host "Replace the value with a placeholder like <PSK_HQ_A1_WAN1>, then run again." -ForegroundColor Red
    exit 1
}

if ($DryRun) {
    git reset --quiet
    Write-Host "`nDry run OK: no secret found. Nothing committed." -ForegroundColor Green
    exit 0
}

# 4. Commit, pull (rebase), push
git commit -m $Message
git pull --rebase
if ($LASTEXITCODE -ne 0) {
    Write-Host "`nConflict during pull. Fix the files, then: git add <file> ; git rebase --continue ; git push" -ForegroundColor Red
    exit 1
}
git push
if ($LASTEXITCODE -ne 0) { Write-Host "Push failed (network or login)." -ForegroundColor Red; exit 1 }

Write-Host "`nDone:" -ForegroundColor Green
git log --oneline -3
