# LocaOuvriers — API Gateway (`services/api-gateway`)

Point d'entrée unique Laravel (stateless) qui expose l'API `/api/*` au frontend React, valide les jetons Bearer auprès de `auth-service`, applique les contrôles de rôle, agrège les statistiques et relaie les appels vers les microservices.

## Configuration
- **Port** : `8000`
- **Services cibles** :
  - `AUTH_SERVICE_URL=http://127.0.0.1:8001`
  - `WORKER_SERVICE_URL=http://127.0.0.1:8002`
  - `RESERVATION_SERVICE_URL=http://127.0.0.1:8003`

## Installation & Démarrage
```powershell
cd services/api-gateway
composer install
copy .env.example .env
php artisan key:generate
php artisan serve --port=8000
```

## Endpoints principaux
- `GET /api/home` — Agrégation `worker-service` + `reservation-service`
- `GET /api/admin/dashboard` — Agrégation `auth-service` + `worker-service` + `reservation-service`
- `/api/auth/*`, `/api/profile`, `/api/clients/*` → `auth-service` (`8001`)
- `/api/trades/*`, `/api/workers/*`, `/api/absences/*`, `/api/salaries/*`, `/api/worker/absences`, `/api/worker/salaries` → `worker-service` (`8002`)
- `/api/reservations/*`, `/api/planning`, `/api/worker/planning`, `/api/assignments/*`, `/api/ads/*`, `/api/uploads/*` → `reservation-service` (`8003`)

## Tests
```powershell
php artisan test
```
