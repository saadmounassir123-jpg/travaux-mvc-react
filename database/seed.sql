-- LocaOuvriers : Jeu de données initiales (comptes de test avec password_hash PHP)
-- Mots de passe des comptes principaux :
--   admin@test.com   -> admin123
--   client@test.com  -> client123
--   ouvrier@test.com -> ouvrier123

USE locaouvriers;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE reviews;
TRUNCATE TABLE ads;
TRUNCATE TABLE salaries;
TRUNCATE TABLE absences;
TRUNCATE TABLE assignments;
TRUNCATE TABLE reservations;
TRUNCATE TABLE workers;
TRUNCATE TABLE trades;
TRUNCATE TABLE users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Utilisateurs
INSERT INTO users (id, nom, email, mot_de_passe, telephone, adresse, role, statut) VALUES
  (1, 'Admin LocaOuvriers', 'admin@test.com', '$2y$10$ArTm71ZvpapKMx4EpzIx9OE8m7XDtZhjMr/AnlV.1wUp9P.IqfBGe', '0600000000', 'Siège Casablanca', 'admin', 'actif'),
  (2, 'Client Test', 'client@test.com', '$2y$10$671qYtEq74m9152BlO7tEe4oq6K.bhZxaxrSQD5h1XUOVxgiY3GSq', '0611111111', '12 rue Mohammed V, Casablanca', 'client', 'actif'),
  (3, 'Fatima Zahra', 'fatima@test.com', '$2y$10$671qYtEq74m9152BlO7tEe4oq6K.bhZxaxrSQD5h1XUOVxgiY3GSq', '0698765432', '24 bd Zerktouni, Casablanca', 'client', 'actif'),
  (4, 'Karim Alaoui', 'karim@test.com', '$2y$10$671qYtEq74m9152BlO7tEe4oq6K.bhZxaxrSQD5h1XUOVxgiY3GSq', '0611223344', '5 avenue Hassan II, Rabat', 'client', 'suspendu'),
  (5, 'Hassan Benali', 'ouvrier@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0622222222', 'Hay Hassani, Casablanca', 'ouvrier', 'actif'),
  (6, 'Youssef Idrissi', 'youssef@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0633333333', 'Maârif, Casablanca', 'ouvrier', 'actif'),
  (7, 'Omar Tahiri', 'omar@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0644444444', 'Agdal, Rabat', 'ouvrier', 'actif'),
  (8, 'Ahmed Jardinier', 'ahmed@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0655555555', 'Ain Diab, Casablanca', 'ouvrier', 'actif'),
  (9, 'Rachid Tazi', 'rachid@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0666666666', 'Sidi Bernoussi, Casablanca', 'ouvrier', 'actif'),
  (10, 'Nabil Peintre', 'nabil@test.com', '$2y$10$Uou31R9EHlPEVAZ35O0Za.LhylLXvctYUnt1.pzBX0UCa03vQ.REO', '0677777777', 'Derb Sultan, Casablanca', 'ouvrier', 'actif');

-- 2. Métiers
INSERT INTO trades (id, nom, tarif_journalier) VALUES
  (1, 'Jardinier', 350.00),
  (2, 'Plombier', 500.00),
  (3, 'Électricien', 550.00),
  (4, 'Peintre', 400.00),
  (5, 'Agent de sécurité', 300.00);

-- 3. Ouvriers
INSERT INTO workers (id, user_id, trade_id, specialites, salaire_mensuel, statut) VALUES
  (1, 5, 3, 'Tableaux électriques, câblage industriel', 4500.00, 'actif'),
  (2, 6, 2, 'Fuites urgentes, installation sanitaire', 4200.00, 'actif'),
  (3, 7, 3, 'Dépannage domestique, éclairage LED', 4200.00, 'actif'),
  (4, 8, 1, 'Taille de haies, tonte, entretien complet', 3600.00, 'actif'),
  (5, 9, 1, 'Arrosage automatique, plantation', 3400.00, 'inactif'),
  (6, 10, 4, 'Peinture intérieure/extérieure, enduit', 3900.00, 'actif');

-- 4. Réservations
INSERT INTO reservations (id, client_id, trade_id, nombre_ouvriers, date_debut, date_fin, adresse, description, montant, statut, paye) VALUES
  (1, 2, 2, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 9 DAY), '12 rue Mohammed V, Casablanca', 'Réparation fuite cuisine et pose mitigeur.', 1000.00, 'terminee', 1),
  (2, 2, 3, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 DAY), '12 rue Mohammed V, Casablanca', 'Installation de prises électriques et contrôle tableau.', 1100.00, 'affectee', 0),
  (3, 2, 1, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 6 DAY), '12 rue Mohammed V, Casablanca', 'Taille de haies et tonte pelouse.', 700.00, 'en_attente', 0),
  (4, 3, 4, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), '24 bd Zerktouni, Casablanca', 'Peinture salon et couloir.', 1200.00, 'acceptee', 0);

-- 5. Affectations (missions journalières)
INSERT INTO assignments (id, reservation_id, worker_id, date_mission, statut, remplace) VALUES
  (1, 1, 2, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'terminee', 0),
  (2, 1, 2, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'terminee', 0),
  (3, 2, 1, CURDATE(), 'planifiee', 0),
  (4, 2, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'planifiee', 0);

-- 6. Absences
INSERT INTO absences (id, worker_id, date_absence, motif, justifiee, statut, retenue, assignment_id, remplacant_id) VALUES
  (1, 1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'Rendez-vous médical', 1, 'validee', 0.00, NULL, NULL),
  (2, 2, DATE_ADD(CURDATE(), INTERVAL 4 DAY), 'Raison personnelle', 0, 'en_attente', 0.00, NULL, NULL);

-- 7. Fiches de paie
INSERT INTO salaries (id, worker_id, mois, annee, salaire_base, jours_absence, retenues, salaire_net, statut) VALUES
  (1, 1, MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)), YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)), 4500.00, 0, 0.00, 4500.00, 'paye'),
  (2, 2, MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)), YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)), 4200.00, 1, 140.00, 4060.00, 'paye');

-- 8. Avis
INSERT INTO reviews (id, reservation_id, client_id, note, commentaire) VALUES
  (1, 1, 2, 5, 'Intervention rapide et travail très propre.');

-- 9. Publicités
INSERT INTO ads (id, titre, image, emplacement, date_debut, date_fin, affichages, actif) VALUES
  (1, 'Outillage Pro Casablanca -20%', NULL, 'haut', DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 25 DAY), 142, 1),
  (2, 'Matériaux de construction Atlas', NULL, 'cote', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 87, 0);
