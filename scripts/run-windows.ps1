$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

if (-not (Test-Path 'vendor/autoload.php')) {
    throw 'Project dependencies are missing. Run .\scripts\setup-windows.ps1 first.'
}
if (-not (Test-Path 'node_modules')) {
    throw 'Frontend dependencies are missing. Run .\scripts\setup-windows.ps1 first.'
}

php artisan native:run
exit $LASTEXITCODE
