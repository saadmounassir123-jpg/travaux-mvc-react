# LocaOuvriers — Auth Service (`services/auth-service`)

Microservice Laravel d'authentification, gestion des profils et administration des comptes clients.  
C'est le **seul** service qui émet et révoque les jetons d'authentification (Laravel Sanctum).

## Configuration
- **Port** : `8001`
- **Base de données MySQL** : `locaouvriers_auth` (127.0.0.1:3307, user `root`)
- **Table principale** : `users` (`id`, `nom`, `email`, `mot_de_passe`, `telephone`, `adresse`, `role`, `statut`, `timestamps`) + `personal_access_tokens`

## Installation & Migration
```powershell
cd services/auth-service
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --port=8001
```

> **Note PHP 8.6** : assurez-vous que `extension=pdo_mysql` et `extension=pdo_sqlite` sont activées dans `php.ini` (ou passez `-d extension=pdo_mysql -d extension=pdo_sqlite`).

## Endpoints
- `POST /api/auth/register` — Inscription client + émission du jeton
- `POST /api/auth/login` — Connexion + émission du jeton
- `POST /api/auth/logout` — Révocation du jeton courant
- `GET /api/auth/me` — Utilisateur authentifié
- `PUT /api/profile` (et `PUT /api/auth/profile`) — Mise à jour du profil
- `GET /api/clients` *(admin)* — Liste des clients
- `PUT /api/clients/{id}/toggle-status` *(admin)* — Suspension / réactivation d'un client
- `/api/internal/*` *(protégé par `X-Internal-Key`)* — Synchronisation des comptes ouvriers et stats clients

## Tests
```powershell
php artisan test
```
