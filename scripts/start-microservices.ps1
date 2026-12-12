# Script de démarrage des 4 microservices Laravel (ports 8000 à 8003)
$root = Split-Path -Parent $PSScriptRoot
$phpExe = (Get-Command php).Source

$services = @(
    @{ Name = 'auth-service'; Port = 8001 },
    @{ Name = 'worker-service'; Port = 8002 },
    @{ Name = 'reservation-service'; Port = 8003 },
    @{ Name = 'api-gateway'; Port = 8000 }
)

foreach ($svc in $services) {
    $publicDir = Join-Path $root "services\$($svc.Name)\public"
    $port = $svc.Port
    Write-Host "Demarrage de $($svc.Name) sur http://127.0.0.1:$port ..." -ForegroundColor Cyan
    Start-Process -FilePath $phpExe -ArgumentList @(
        '-d', 'extension=pdo_mysql',
        '-d', 'extension=pdo_sqlite',
        '-S', "127.0.0.1:$port",
        '..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php'
    ) -WorkingDirectory $publicDir
}

Write-Host "Tous les microservices sont lances. Lancez ensuite 'npm run dev' a la racine." -ForegroundColor Green
