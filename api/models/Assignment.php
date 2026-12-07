<?php
/**
 * Modèle Assignment : accès PDO à la table `assignments`.
 */

class Assignment
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getByReservation(int $reservationId): array
    {
        $st = $this->pdo->prepare(
            'SELECT a.id, a.reservation_id, a.worker_id, a.date_mission, a.statut, a.remplace,
                    u.nom AS ouvrier
             FROM assignments a
             JOIN workers w ON w.id = a.worker_id
             JOIN users u ON u.id = w.user_id
             WHERE a.reservation_id = ?
             ORDER BY a.date_mission ASC, u.nom ASC'
        );
        $st->execute([$reservationId]);
        return $st->fetchAll();
    }

    public function getPlanningByMonth(int $mois, int $annee): array
    {
        $st = $this->pdo->prepare(
            'SELECT a.id, a.date_mission, a.reservation_id, a.statut, a.remplace,
                    u.nom AS ouvrier, t.nom AS metier, uc.nom AS client_nom
             FROM assignments a
             JOIN workers w ON w.id = a.worker_id
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             JOIN reservations r ON r.id = a.reservation_id
             JOIN users uc ON uc.id = r.client_id
             WHERE MONTH(a.date_mission) = ? AND YEAR(a.date_mission) = ?
             ORDER BY a.date_mission ASC, u.nom ASC'
        );
        $st->execute([$mois, $annee]);
        return $st->fetchAll();
    }

    public function getByWorker(int $workerId): array
    {
        $st = $this->pdo->prepare(
            'SELECT a.id, a.reservation_id, a.date_mission, a.statut, a.remplace,
                    r.adresse, r.description, uc.nom AS client_nom, uc.telephone AS client_tel,
                    t.nom AS metier
             FROM assignments a
             JOIN reservations r ON r.id = a.reservation_id
             JOIN users uc ON uc.id = r.client_id
             JOIN trades t ON t.id = r.trade_id
             WHERE a.worker_id = ?
             ORDER BY a.date_mission DESC, a.id DESC'
        );
        $st->execute([$workerId]);
        return $st->fetchAll();
    }

    public function findByIdAndWorker(int $id, int $workerId): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM assignments WHERE id = ? AND worker_id = ? LIMIT 1');
        $st->execute([$id, $workerId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function countDistinctWorkersForReservation(int $reservationId): int
    {
        $st = $this->pdo->prepare('SELECT COUNT(DISTINCT worker_id) FROM assignments WHERE reservation_id = ?');
        $st->execute([$reservationId]);
        return (int)$st->fetchColumn();
    }

    public function hasStartedForReservation(int $reservationId): bool
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM assignments WHERE reservation_id = ? AND statut IN ('en_cours', 'terminee')"
        );
        $st->execute([$reservationId]);
        return (int)$st->fetchColumn() > 0;
    }

    public function isWorkerAlreadyAssignedInReservation(int $reservationId, int $workerId): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM assignments WHERE reservation_id = ? AND worker_id = ?');
        $st->execute([$reservationId, $workerId]);
        return (int)$st->fetchColumn() > 0;
    }

    public function findConflictDate(int $workerId, string $start, string $end): ?string
    {
        $st = $this->pdo->prepare(
            'SELECT date_mission FROM assignments WHERE worker_id = ? AND date_mission BETWEEN ? AND ? ORDER BY date_mission ASC LIMIT 1'
        );
        $st->execute([$workerId, $start, $end]);
        $date = $st->fetchColumn();
        return $date ?: null;
    }

    public function findAbsenceDate(int $workerId, string $start, string $end): ?string
    {
        $st = $this->pdo->prepare(
            'SELECT date_absence FROM absences WHERE worker_id = ? AND date_absence BETWEEN ? AND ? ORDER BY date_absence ASC LIMIT 1'
        );
        $st->execute([$workerId, $start, $end]);
        $date = $st->fetchColumn();
        return $date ?: null;
    }

    public function assignWorkerToPeriod(int $reservationId, int $workerId, array $dates, int $expectedWorkers): void
    {
        $this->pdo->beginTransaction();
        try {
            $stInsert = $this->pdo->prepare(
                'INSERT INTO assignments (reservation_id, worker_id, date_mission) VALUES (?, ?, ?)'
            );
            foreach ($dates as $day) {
                $stInsert->execute([$reservationId, $workerId, $day]);
            }

            $assignedCount = $this->countDistinctWorkersForReservation($reservationId);
            if ($assignedCount >= $expectedWorkers) {
                $stUp = $this->pdo->prepare("UPDATE reservations SET statut = 'affectee' WHERE id = ?");
                $stUp->execute([$reservationId]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteByReservation(int $reservationId): void
    {
        $st = $this->pdo->prepare('DELETE FROM assignments WHERE reservation_id = ?');
        $st->execute([$reservationId]);
    }

    public function updateStatus(int $id, string $statut): void
    {
        $st = $this->pdo->prepare('UPDATE assignments SET statut = ? WHERE id = ?');
        $st->execute([$statut, $id]);
    }
}
