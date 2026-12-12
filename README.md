# LocaOuvriers — Application Microservices (React + Laravel 13 + MySQL)

Application de location d'ouvriers qualifiés à la journée, migrée vers une architecture **microservices Laravel 13** tout en conservant le backend PHP natif (`api/`) comme version de référence :

- **Frontend** : React 18 + Vite + `react-router-dom` (`src/`), connecté à `api-gateway` par jetons Bearer
- **Microservices Laravel (`services/`)** :
  - `services/api-gateway` (port `8000`) — Passerelle HTTP, validation des jetons via `auth-service`, agrégation `/api/home` et `/api/admin/dashboard`
  - `services/auth-service` (port `8001`, base `locaouvriers_auth`) — Authentification Sanctum, profils, administration clients
  - `services/worker-service` (port `8002`, base `locaouvriers_workers`) — Métiers, ouvriers, absences, remplacements, salaires
  - `services/reservation-service` (port `8003`, base `locaouvriers_reservations`) — Réservations, affectations, planning, avis, publicités
- **Backend de référence (conservé intact)** : API REST en PHP 8 natif (`api/`) + schéma monolithique (`database/`)

### Démarrage rapide des microservices (Windows)
1. Démarrez MySQL (XAMPP, `127.0.0.1:3307`, user `root`, mot de passe vide) et créez les bases `locaouvriers_auth`, `locaouvriers_workers`, `locaouvriers_reservations`.
2. Initialisez les services (`.env`, clés, migrations et seeds) :
   ```powershell
   .\scripts\setup-microservices.ps1
   ```
3. Démarrez les 4 services Laravel (`8000`–`8003`) puis le frontend Vite (`5173`) :
   ```powershell
   .\scripts\start-microservices.ps1
   npm run dev
   ```

---

## 📁 Architecture du projet (référence PHP natif + Frontend)

```text
travaux_mvc_react/
├── api/
│   ├── config/
│   │   └── database.php          # Configuration PDO (hôte, port 3307, base, identifiants)
│   ├── core/
│   │   ├── Auth.php              # Sessions PHP, cookie, contrôle d'accès par rôle
│   │   ├── Response.php          # Réponses JSON, codes HTTP et en-têtes CORS
│   │   ├── Router.php            # Routeur REST léger
│   │   └── Validator.php         # Validation et assainissement des entrées
│   ├── models/                   # 1 modèle PDO par table (User, Trade, Worker, Reservation, Assignment, Absence, Salary, Ad)
│   ├── controllers/              # Contrôleurs REST (Auth, Dashboard, Trade, Worker, Client, Reservation, Planning, Absence, Salary, Ad)
│   ├── uploads/                  # Images uploadées pour les publicités
│   ├── index.php                 # Point d'entrée unique de l'API
│   └── .htaccess                 # Réécriture URL Apache vers index.php
├── database/
│   ├── schema.sql                # Création de la base et des 9 tables avec FK et index
│   └── seed.sql                  # Données de test (mots de passe hachés avec password_hash)
├── src/
│   ├── services/api.js           # Client fetch centralisé (credentials: 'include')
│   ├── components/               # Header, Footer, Badge
│   └── pages/                    # Pages publiques, Client, Admin et Ouvrier connectées à l'API
└── vite.config.js                # Proxy '/api' vers http://localhost/travaux_mvc_react/api
```

---

## 🚀 Installation pas à pas (XAMPP)

### 1. Prérequis
- **XAMPP** (Apache + PHP 8+ + MySQL)
- **Node.js** (18+ recommandé) et `npm`
- Le dossier du projet placé dans `c:\xampp\htdocs\travaux_mvc_react`

### 2. Démarrer Apache et MySQL dans XAMPP
1. Ouvrez le panneau de contrôle **XAMPP**.
2. Démarrez **Apache** (port `80`).
3. Démarrez **MySQL** (configuré sur le port **`3307`**).

### 3. Importer la base de données dans phpMyAdmin
1. Ouvrez phpMyAdmin (`http://localhost/phpmyadmin`).
2. Allez dans l'onglet **Importer**.
3. Importez d'abord `database/schema.sql` (crée la base `locaouvriers` et les 9 tables).
4. Importez ensuite `database/seed.sql` (insère les comptes et données de test).

### 4. Vérifier la configuration de la base de données
Le fichier [api/config/database.php](api/config/database.php) centralise la configuration MySQL :
```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3307);
define('DB_NAME', 'locaouvriers');
define('DB_USER', 'root');
define('DB_PASS', '');
```
Modifiez uniquement ces constantes si votre port ou mot de passe MySQL diffère.

### 5. Installer et lancer le frontend React
Dans le dossier `travaux_mvc_react/` :
```bash
npm install
npm run dev
```
Ouvrez ensuite votre navigateur sur `http://localhost:5173`.

> Le proxy configuré dans `vite.config.js` redirige automatiquement toutes les requêtes `/api/...` vers `http://localhost/travaux_mvc_react/api/...`.

---

## 👤 Comptes de test (`seed.sql`)

| Rôle | Email | Mot de passe | Statut |
|---|---|---|---|
| **Administrateur** | `admin@test.com` | `admin123` | Actif |
| **Client** | `client@test.com` | `client123` | Actif |
| **Client** | `fatima@test.com` | `client123` | Actif |
| **Client (test blocage)** | `karim@test.com` | `client123` | Suspendu |
| **Ouvrier** | `ouvrier@test.com` | `ouvrier123` | Actif |
| **Ouvrier** | `youssef@test.com` | `ouvrier123` | Actif |
| **Ouvrier** | `omar@test.com` | `ouvrier123` | Actif |

---

## 🔌 Endpoints de l'API REST (`/api`)

### Authentification & Profil
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `POST` | `/api/auth/login` | Public | Connexion par email + mot de passe (session PHP + `session_regenerate_id`) |
| `POST` | `/api/auth/register` | Public | Inscription d'un nouveau compte client |
| `POST` | `/api/auth/logout` | Connecté | Déconnexion et destruction de session |
| `GET` | `/api/auth/me` | Connecté | Récupération de l'utilisateur courant (restauration au rechargement) |
| `PUT` | `/api/auth/profile` | Connecté | Mise à jour du profil et changement optionnel de mot de passe |

### Accueil & Tableau de bord
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/home` | Public | Liste des métiers avec nombre d'ouvriers actifs + statistiques globales |
| `GET` | `/api/admin/dashboard` | `admin` | KPIs opérationnels et financiers du tableau de bord |

### Métiers (`trades`)
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/trades` | Public | Liste des métiers et tarifs journaliers |
| `POST` | `/api/trades` | `admin` | Ajouter un métier |
| `PUT` | `/api/trades/{id}` | `admin` | Modifier un métier |
| `DELETE` | `/api/trades/{id}` | `admin` | Supprimer un métier (bloqué si utilisé) |

### Ouvriers (`workers`)
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/workers` | `admin` | Liste des ouvriers |
| `GET` | `/api/workers/{id}` | `admin` | Détail d'un ouvrier |
| `POST` | `/api/workers` | `admin` | Créer un compte et une fiche ouvrier |
| `PUT` | `/api/workers/{id}` | `admin` | Modifier un ouvrier et son statut |
| `DELETE` | `/api/workers/{id}` | `admin` | Supprimer un ouvrier (bloqué si missions planifiées/en cours) |

### Clients (`users` avec rôle `client`)
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/clients` | `admin` | Liste des clients |
| `PUT` | `/api/clients/{id}/toggle-status` | `admin` | Suspendre ou réactiver un compte client |

### Réservations (`reservations` & `assignments`)
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/reservations` | `client` / `admin` | Ses réservations (`client`) ou toutes avec filtre `?statut=` (`admin`) |
| `GET` | `/api/reservations/{id}` | `client` (propriétaire) / `admin` | Détail d'une réservation, missions et ouvriers disponibles |
| `POST` | `/api/reservations` | `client` | Créer une réservation (calcul serveur du montant + contrôle disponibilité) |
| `PUT` | `/api/reservations/{id}` | `client` (propriétaire) | Modifier une réservation `en_attente` |
| `POST` | `/api/reservations/{id}/cancel` | `client` (propriétaire) / `admin` | Annuler tant que la mission n'a pas commencé |
| `POST` | `/api/reservations/{id}/accept` | `admin` | Accepter une réservation `en_attente` |
| `POST` | `/api/reservations/{id}/refuse` | `admin` | Refuser une réservation `en_attente` |
| `POST` | `/api/reservations/{id}/payment` | `admin` | Marquer payée / retirer le paiement |
| `POST` | `/api/reservations/{id}/assign` | `admin` | Affecter un ouvrier libre (refuse en cas de conflit journalier) |

### Planning & Pointage ouvrier
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/planning?mois=&annee=` | `admin` | Planning mensuel de toutes les missions |
| `GET` | `/api/worker/planning` | `ouvrier` | Missions affectées à l'ouvrier connecté |
| `POST` | `/api/assignments/{id}/start` | `ouvrier` | Démarrer une mission planifiée pour aujourd'hui |
| `POST` | `/api/assignments/{id}/finish` | `ouvrier` | Terminer une mission en cours (synchronise la réservation) |

### Absences & Remplacements
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/absences` | `admin` | Liste des absences et candidats remplaçants |
| `POST` | `/api/absences/{id}/validate` | `admin` | Valider (justifiée, retenue = 0 DH) |
| `POST` | `/api/absences/{id}/refuse` | `admin` | Refuser (non justifiée, retenue = salaire ÷ 30) |
| `POST` | `/api/absences/{id}/replace` | `admin` | Affecter un ouvrier remplaçant disponible |
| `GET` | `/api/worker/absences` | `ouvrier` | Historique des absences de l'ouvrier connecté |
| `POST` | `/api/worker/absences` | `ouvrier` | Déclarer une absence (marque une mission du jour `a_remplacer`) |

### Salaires
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/salaries?mois=&annee=` | `admin` | Fiches de paie de la période |
| `POST` | `/api/salaries/generate` | `admin` | Générer / recalculer les fiches du mois avec déduction des retenues |
| `POST` | `/api/salaries/{id}/pay` | `admin` | Marquer une fiche de paie comme payée |
| `GET` | `/api/worker/salaries` | `ouvrier` | Fiches de paie de l'ouvrier connecté |

### Publicités (`ads`)
| Méthode | Endpoint | Accès | Description |
|---|---|---|---|
| `GET` | `/api/ads` | `admin` | Liste des publicités |
| `POST` | `/api/ads` | `admin` | Ajouter une publicité (JSON ou `multipart/form-data` avec image) |
| `PUT` | `/api/ads/{id}/toggle` | `admin` | Activer ou désactiver une publicité |
| `DELETE` | `/api/ads/{id}` | `admin` | Supprimer une publicité |
