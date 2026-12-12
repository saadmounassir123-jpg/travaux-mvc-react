# Script d'initialisation des 4 microservices Laravel (Windows PowerShell)
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot

$services = @('auth-service', 'worker-service', 'reservation-service', 'api-gateway')

foreach ($svc in $services) {
    $dir = Join-Path $root "services\$svc"
    Write-Host "=== Configuration de $svc ===" -ForegroundColor Cyan
    Push-Location $dir

    if (-not (Test-Path '.env')) {
        Copy-Item '.env.example' '.env'
    }

    composer install --no-interaction
    php -d extension=pdo_sqlite -d extension=pdo_mysql artisan key:generate --force

    if ($svc -ne 'api-gateway') {
        php -d extension=pdo_mysql -d extension=pdo_sqlite artisan migrate:fresh --seed
    }

    Pop-Location
}

Write-Host "Initialisation terminee." -ForegroundColor Green
