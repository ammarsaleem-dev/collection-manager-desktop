$ErrorActionPreference = 'Stop'

$DatabasePath = Join-Path $env:APPDATA 'CollectionManager\database.sqlite'
$BackupDirectory = Join-Path $env:USERPROFILE 'Documents\CollectionManagerBackups'

if (-not (Test-Path $DatabasePath)) {
    throw "Database file was not found: $DatabasePath"
}

Write-Warning 'Close Collection Manager and stop its scheduler before copying the SQLite database.'
New-Item -ItemType Directory -Path $BackupDirectory -Force | Out-Null
$Stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$BackupPath = Join-Path $BackupDirectory "database-$Stamp.sqlite"
Copy-Item -LiteralPath $DatabasePath -Destination $BackupPath

Write-Host "Backup created: $BackupPath" -ForegroundColor Green
