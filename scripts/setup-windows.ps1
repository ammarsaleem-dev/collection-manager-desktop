$ErrorActionPreference = 'Stop'
$ProjectRoot = Split-Path -Parent $PSScriptRoot
Set-Location $ProjectRoot

function Require-Command([string]$Name) {
    if (-not (Get-Command $Name -ErrorAction SilentlyContinue)) {
        throw "Required command '$Name' was not found. Install PHP 8.3+, Composer 2, and Node.js 22+ first."
    }
}

Require-Command 'php'
Require-Command 'composer'
Require-Command 'node'
Require-Command 'npm'

$PhpVersion = (& php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;").Trim()
if ([version]$PhpVersion -lt [version]'8.3') {
    throw "PHP 8.3 or newer is required. Detected PHP $PhpVersion."
}
$NodeMajor = [int]((& node -p "process.versions.node.split('.')[0]").Trim())
if ($NodeMajor -lt 22) {
    throw "Node.js 22 or newer is required. Detected major version $NodeMajor."
}

Write-Host '[1/7] Installing PHP packages...' -ForegroundColor Cyan
composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed.' }

Write-Host '[2/7] Installing JavaScript packages...' -ForegroundColor Cyan
npm install
if ($LASTEXITCODE -ne 0) { throw 'NPM installation failed.' }

Write-Host '[3/7] Preparing environment...' -ForegroundColor Cyan
if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
php artisan key:generate --force
if ($LASTEXITCODE -ne 0) { throw 'Application key generation failed.' }

Write-Host '[4/7] Installing NativePHP desktop runtime...' -ForegroundColor Cyan
php artisan native:install --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'NativePHP installation failed.' }

Write-Host '[5/7] Creating/updating the local SQLite schema...' -ForegroundColor Cyan
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'Database migration failed.' }

Write-Host '[6/7] Creating the first manager account...' -ForegroundColor Cyan
php artisan app:create-admin
if ($LASTEXITCODE -ne 0) { throw 'Manager account creation failed.' }

Write-Host '[7/7] Setup completed.' -ForegroundColor Green
Write-Host 'Run the desktop app with: .\scripts\run-windows.ps1'
Write-Host 'The SQLite database is stored in the current Windows user AppData folder, outside this project directory.'
