$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

if (-not (Test-Path 'vendor/autoload.php')) {
    throw 'Project dependencies are missing. Run .\scripts\setup-windows.ps1 first.'
}

Write-Host 'Collection Manager scheduler is running. Keep this window open.' -ForegroundColor Green
Write-Host 'Press Ctrl+C to stop scheduled reminders and escalation checks.'
php artisan schedule:work
exit $LASTEXITCODE
