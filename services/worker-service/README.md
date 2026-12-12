# LocaOuvriers — Worker Service (`services/worker-service`)

Microservice Laravel de gestion des métiers, ouvriers, absences, remplacements et fiches de paie.

## Configuration
- **Port** : `8002`
- **Base de données MySQL** : `locaouvriers_workers` (127.0.0.1:3307, user `root`)
- **Tables** : `trades`, `workers`, `absences`, `salaries`

## Installation & Migration
```powershell
cd services/worker-service
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8002
```

## Endpoints
- `GET /api/trades` — Liste publique des métiers et nombre d'ouvriers actifs
- `POST /api/trades`, `PUT /api/trades/{id}`, `DELETE /api/trades/{id}` *(admin)*
- `GET /api/workers`, `GET /api/workers/{id}`, `POST /api/workers`, `PUT /api/workers/{id}`, `DELETE /api/workers/{id}` *(admin, synchronise les comptes ouvriers avec `auth-service`)*
- `GET /api/absences`, `POST /api/absences/{id}/validate`, `POST /api/absences/{id}/refuse`, `POST /api/absences/{id}/replace` *(admin)*
- `GET /api/worker/absences`, `POST /api/worker/absences` *(ouvrier)*
- `GET /api/salaries`, `POST /api/salaries/generate`, `POST /api/salaries/{id}/pay` *(admin)*
- `GET /api/worker/salaries` *(ouvrier)*
- `/api/internal/*` *(protégé par `X-Internal-Key`)* — Disponibilité, vérification absences et stats pour `reservation-service` et `api-gateway`

## Tests
```powershell
php artisan test
```
