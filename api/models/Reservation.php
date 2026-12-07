<?php
/**
 * Modèle Reservation : accès PDO à la table `reservations`.
 */

class Reservation
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAll(?string $statut = null, ?int $clientId = null): array
    {
        $sql = 'SELECT r.*, t.nom AS metier, t.tarif_journalier,
                       u.nom AS client_nom, u.telephone AS client_tel,
                       (SELECT COUNT(DISTINCT worker_id) FROM assignments a WHERE a.reservation_id = r.id) AS nb_affectes
                FROM reservations r
                JOIN trades t ON t.id = r.trade_id
                JOIN users u ON u.id = r.client_id';

        $conditions = [];
        $params = [];

        if ($statut !== null && $statut !== '') {
            $conditions[] = 'r.statut = ?';
            $params[] = $statut;
        }
        if ($clientId !== null) {
            $conditions[] = 'r.client_id = ?';
            $params[] = $clientId;
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT r.*, t.nom AS metier, t.tarif_journalier,
                    u.nom AS client_nom, u.telephone AS client_tel,
                    (SELECT COUNT(DISTINCT worker_id) FROM assignments a WHERE a.reservation_id = r.id) AS nb_affectes
             FROM reservations r
             JOIN trades t ON t.id = r.trade_id
             JOIN users u ON u.id = r.client_id
             WHERE r.id = ?
             LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO reservations (client_id, trade_id, nombre_ouvriers, date_debut, date_fin, adresse, description, montant)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $data['client_id'],
            $data['trade_id'],
            $data['nombre_ouvriers'],
            $data['date_debut'],
            $data['date_fin'],
            $data['adresse'],
            $data['description'] ?? '',
            $data['montant'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updatePending(int $id, array $data): void
    {
        $st = $this->pdo->prepare(
            'UPDATE reservations
             SET trade_id = ?, nombre_ouvriers = ?, date_debut = ?, date_fin = ?, adresse = ?, description = ?, montant = ?
             WHERE id = ?'
        );
        $st->execute([
            $data['trade_id'],
            $data['nombre_ouvriers'],
            $data['date_debut'],
            $data['date_fin'],
            $data['adresse'],
            $data['description'] ?? '',
            $data['montant'],
            $id,
        ]);
    }

    public function updateStatus(int $id, string $statut): void
    {
        $st = $this->pdo->prepare('UPDATE reservations SET statut = ? WHERE id = ?');
        $st->execute([$statut, $id]);
    }

    public function updatePayment(int $id, int $paye): void
    {
        $st = $this->pdo->prepare('UPDATE reservations SET paye = ? WHERE id = ?');
        $st->execute([$paye, $id]);
    }

    public function syncStatusFromAssignments(int $reservationId): void
    {
        $stTotal = $this->pdo->prepare('SELECT COUNT(*) FROM assignments WHERE reservation_id = ?');
        $stTotal->execute([$reservationId]);
        $total = (int)$stTotal->fetchColumn();
        if ($total === 0) {
            return;
        }

        $stDone = $this->pdo->prepare("SELECT COUNT(*) FROM assignments WHERE reservation_id = ? AND statut = 'terminee'");
        $stDone->execute([$reservationId]);
        $finies = (int)$stDone->fetchColumn();

        $stStarted = $this->pdo->prepare("SELECT COUNT(*) FROM assignments WHERE reservation_id = ? AND statut IN ('en_cours', 'terminee')");
        $stStarted->execute([$reservationId]);
        $commencees = (int)$stStarted->fetchColumn();

        if ($finies === $total) {
            $this->updateStatus($reservationId, 'terminee');
        } elseif ($commencees > 0) {
            $this->updateStatus($reservationId, 'en_cours');
        }
    }
}
