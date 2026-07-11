# Build the Prowl Station .dlm package on Windows.
# Usage: powershell -ExecutionPolicy Bypass -File .\build.ps1
$ErrorActionPreference = "Stop"

$here = Split-Path -Parent $MyInvocation.MyCommand.Path
$plugin = Join-Path $here "plugin"
$out = Join-Path $here "prowl-station.dlm"

# Validate PHP syntax if php is on PATH.
if (Get-Command php -ErrorAction SilentlyContinue) {
    php -l (Join-Path $plugin "search.php")
}

if (Test-Path $out) { Remove-Item $out }

Push-Location $plugin
try {
    # tar.exe (bsdtar) ships with Windows 10+. Files sit at the archive root.
    tar.exe -a -zcf $out INFO search.php
}
finally {
    Pop-Location
}

Write-Host "Built: $out"
tar.exe -tzf $out
