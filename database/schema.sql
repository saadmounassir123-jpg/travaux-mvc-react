-- LocaOuvriers : Schéma complet de la base de données
-- Compatible MySQL 8+ / MariaDB (XAMPP)

CREATE DATABASE IF NOT EXISTS locaouvriers
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE locaouvriers;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS ads;
DROP TABLE IF EXISTS salaries;
DROP TABLE IF EXISTS absences;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS workers;
DROP TABLE IF EXISTS trades;
DROP TABLE IF EXISTS users;

-- 1. Utilisateurs (clients, ouvriers, administrateurs)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  telephone VARCHAR(30) DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  role ENUM('client', 'ouvrier', 'admin') NOT NULL DEFAULT 'client',
  statut ENUM('actif', 'suspendu') NOT NULL DEFAULT 'actif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Métiers et tarifs journaliers
CREATE TABLE trades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL UNIQUE,
  tarif_journalier DECIMAL(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Fiches ouvriers (liées à un compte utilisateur)
CREATE TABLE workers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  trade_id INT NOT NULL,
  specialites VARCHAR(255) DEFAULT NULL,
  salaire_mensuel DECIMAL(10,2) NOT NULL,
  statut ENUM('actif', 'inactif') NOT NULL DEFAULT 'actif',
  CONSTRAINT fk_workers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_workers_trade FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE RESTRICT,
  INDEX idx_workers_trade (trade_id),
  INDEX idx_workers_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Réservations clients
CREATE TABLE reservations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  client_id INT NOT NULL,
  trade_id INT NOT NULL,
  nombre_ouvriers INT NOT NULL DEFAULT 1,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  adresse VARCHAR(255) NOT NULL,
  description TEXT DEFAULT NULL,
  montant DECIMAL(10,2) NOT NULL,
  statut ENUM('en_attente', 'acceptee', 'affectee', 'en_cours', 'terminee', 'refusee', 'annulee') NOT NULL DEFAULT 'en_attente',
  paye TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reservations_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reservations_trade FOREIGN KEY (trade_id) REFERENCES trades(id) ON DELETE RESTRICT,
  INDEX idx_reservations_client (client_id),
  INDEX idx_reservations_statut (statut),
  INDEX idx_reservations_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Affectations journalières (1 mission max par ouvrier et par jour)
CREATE TABLE assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL,
  worker_id INT NOT NULL,
  date_mission DATE NOT NULL,
  statut ENUM('planifiee', 'en_cours', 'terminee', 'a_remplacer') NOT NULL DEFAULT 'planifiee',
  remplace TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY un_ouvrier_par_jour (worker_id, date_mission),
  CONSTRAINT fk_assignments_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
  INDEX idx_assignments_date (date_mission),
  INDEX idx_assignments_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Absences et remplacements
CREATE TABLE absences (
  id INT AUTO_INCREMENT PRIMARY KEY,
  worker_id INT NOT NULL,
  date_absence DATE NOT NULL,
  motif VARCHAR(255) DEFAULT NULL,
  justifiee TINYINT(1) NOT NULL DEFAULT 0,
  statut ENUM('en_attente', 'validee', 'refusee') NOT NULL DEFAULT 'en_attente',
  retenue DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  assignment_id INT DEFAULT NULL,
  remplacant_id INT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY une_absence_par_jour (worker_id, date_absence),
  CONSTRAINT fk_absences_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
  CONSTRAINT fk_absences_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE SET NULL,
  CONSTRAINT fk_absences_remplacant FOREIGN KEY (remplacant_id) REFERENCES workers(id) ON DELETE SET NULL,
  INDEX idx_absences_date (date_absence),
  INDEX idx_absences_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Fiches de paie mensuelles
CREATE TABLE salaries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  worker_id INT NOT NULL,
  mois TINYINT NOT NULL,
  annee SMALLINT NOT NULL,
  salaire_base DECIMAL(10,2) NOT NULL,
  jours_absence INT NOT NULL DEFAULT 0,
  retenues DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  salaire_net DECIMAL(10,2) NOT NULL,
  statut ENUM('a_payer', 'paye') NOT NULL DEFAULT 'a_payer',
  UNIQUE KEY une_fiche_par_mois (worker_id, mois, annee),
  CONSTRAINT fk_salaries_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE,
  INDEX idx_salaries_periode (annee, mois)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Avis clients sur les réservations
CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT NOT NULL UNIQUE,
  client_id INT NOT NULL,
  note TINYINT NOT NULL,
  commentaire TEXT DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reviews_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_client FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Publicités (page admin Publicités)
CREATE TABLE ads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  image VARCHAR(255) DEFAULT NULL,
  emplacement ENUM('haut', 'cote', 'bas') NOT NULL DEFAULT 'haut',
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  affichages INT NOT NULL DEFAULT 0,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ads_actif_dates (actif, date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
