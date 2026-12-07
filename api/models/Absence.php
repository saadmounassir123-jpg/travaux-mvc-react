<?php
/**
 * Modèle Absence : accès PDO à la table `absences`.
 */

class Absence
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAllAdmin(): array
    {
        $st = $this->pdo->query(
            'SELECT ab.id, ab.worker_id, ab.date_absence, ab.motif, ab.justifiee, ab.statut, ab.retenue,
                    ab.assignment_id AS mission_id, ab.remplacant_id,
                    u.nom AS ouvrier, t.nom AS metier, w.trade_id,
                    a.reservation_id, a.statut AS mission_statut,
                    ur.nom AS remplacant
             FROM absences ab
             JOIN workers w ON w.id = ab.worker_id
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             LEFT JOIN assignments a ON a.id = ab.assignment_id
             LEFT JOIN workers wr ON wr.id = ab.remplacant_id
             LEFT JOIN users ur ON ur.id = wr.user_id
             ORDER BY ab.date_absence DESC, ab.id DESC'
        );
        $rows = $st->fetchAll();

        $workerModel = new Worker($this->pdo);
        foreach ($rows as &$row) {
            $row['justifiee'] = (bool)$row['justifiee'];
            $row['retenue'] = (float)$row['retenue'];
            if ($row['mission_statut'] === 'a_remplacer' && empty($row['remplacant'])) {
                $row['candidats'] = $workerModel->getAvailableReplacement(
                    (int)$row['trade_id'],
                    $row['date_absence'],
                    (int)$row['worker_id']
                );
            } else {
                $row['candidats'] = [];
            }
        }

        return $rows;
    }

    public function getByWorker(int $workerId): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, date_absence, motif, justifiee, statut, retenue, assignment_id
             FROM absences
             WHERE worker_id = ?
             ORDER BY date_absence DESC, id DESC'
        );
        $st->execute([$workerId]);
        $rows = $st->fetchAll();
        foreach ($rows as &$row) {
            $row['justifiee'] = (bool)$row['justifiee'];
            $row['retenue'] = (float)$row['retenue'];
        }
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT ab.*, w.trade_id, w.salaire_mensuel, a.statut AS mission_statut, a.reservation_id
             FROM absences ab
             JOIN workers w ON w.id = ab.worker_id
             LEFT JOIN assignments a ON a.id = ab.assignment_id
             WHERE ab.id = ?
             LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function existsForWorkerDate(int $workerId, string $date): bool
    {
        $st = $this->pdo->prepare('SELECT COUNT(*) FROM absences WHERE worker_id = ? AND date_absence = ?');
        $st->execute([$workerId, $date]);
        return (int)$st->fetchColumn() > 0;
    }

    public function createByWorker(int $workerId, string $date, string $motif): int
    {
        $this->pdo->beginTransaction();
        try {
            // Vérifie si l'ouvrier a une mission planifiée ce jour-là
            $stA = $this->pdo->prepare(
                "SELECT id FROM assignments WHERE worker_id = ? AND date_mission = ? AND statut = 'planifiee' LIMIT 1"
            );
            $stA->execute([$workerId, $date]);
            $assignmentId = $stA->fetchColumn() ?: null;

            if ($assignmentId !== null) {
                $stUp = $this->pdo->prepare("UPDATE assignments SET statut = 'a_remplacer' WHERE id = ?");
                $stUp->execute([(int)$assignmentId]);
            }

            $st = $this->pdo->prepare(
                "INSERT INTO absences (worker_id, date_absence, motif, justifiee, statut, retenue, assignment_id)
                 VALUES (?, ?, ?, 0, 'en_attente', 0.00, ?)"
            );
            $st->execute([$workerId, $date, $motif, $assignmentId ? (int)$assignmentId : null]);
            $id = (int)$this->pdo->lastInsertId();

            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function validate(int $id): void
    {
        $st = $this->pdo->prepare(
            "UPDATE absences SET justifiee = 1, statut = 'validee', retenue = 0.00 WHERE id = ?"
        );
        $st->execute([$id]);
    }

    public function refuse(int $id, float $retenue): void
    {
        $st = $this->pdo->prepare(
            "UPDATE absences SET justifiee = 0, statut = 'refusee', retenue = ? WHERE id = ?"
        );
        $st->execute([$retenue, $id]);
    }

    public function replaceMission(int $absenceId, int $assignmentId, int $remplacantWorkerId): void
    {
        $this->pdo->beginTransaction();
        try {
            $stAssign = $this->pdo->prepare(
                "UPDATE assignments SET worker_id = ?, statut = 'planifiee', remplace = 1 WHERE id = ?"
            );
            $stAssign->execute([$remplacantWorkerId, $assignmentId]);

            $stAbs = $this->pdo->prepare('UPDATE absences SET remplacant_id = ? WHERE id = ?');
            $stAbs->execute([$remplacantWorkerId, $absenceId]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
