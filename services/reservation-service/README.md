# LocaOuvriers — Reservation Service (`services/reservation-service`)

Microservice Laravel de gestion des réservations, affectations journalières, planning ouvrier/admin, avis et publicités.

## Configuration
- **Port** : `8003`
- **Base de données MySQL** : `locaouvriers_reservations` (127.0.0.1:3307, user `root`)
- **Tables** : `reservations`, `assignments`, `reviews`, `ads`

## Installation & Migration
```powershell
cd services/reservation-service
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8003
```

## Endpoints
- `GET /api/reservations`, `GET /api/reservations/{id}`, `POST /api/reservations`, `PUT /api/reservations/{id}`, `POST /api/reservations/{id}/cancel` *(client & admin)*
- `POST /api/reservations/{id}/accept`, `refuse`, `payment`, `assign` *(admin)*
- `GET /api/planning` *(admin)*
- `GET /api/worker/planning`, `POST /api/assignments/{id}/start`, `finish` *(ouvrier)*
- `GET /api/ads`, `POST /api/ads`, `PUT /api/ads/{id}/toggle`, `DELETE /api/ads/{id}` *(admin)*
- `GET /api/uploads/{filename}` — Images de publicité
- `/api/internal/*` *(protégé par `X-Internal-Key`)* — Coordination avec `worker-service` et stats pour `api-gateway`

## Tests
```powershell
php artisan test
```
