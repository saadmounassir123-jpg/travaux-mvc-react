<?php
/**
 * Modèle Salary : accès PDO à la table `salaries`.
 */

class Salary
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getByPeriod(int $mois, int $annee): array
    {
        $st = $this->pdo->prepare(
            'SELECT s.id, s.worker_id, s.mois, s.annee, s.salaire_base, s.jours_absence, s.retenues, s.salaire_net, s.statut,
                    u.nom AS ouvrier, t.nom AS metier
             FROM salaries s
             JOIN workers w ON w.id = s.worker_id
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             WHERE s.mois = ? AND s.annee = ?
             ORDER BY u.nom ASC'
        );
        $st->execute([$mois, $annee]);
        return $st->fetchAll();
    }

    public function getByWorker(int $workerId): array
    {
        $st = $this->pdo->prepare(
            'SELECT id, mois, annee, salaire_base, jours_absence, retenues, salaire_net, statut
             FROM salaries
             WHERE worker_id = ?
             ORDER BY annee DESC, mois DESC'
        );
        $st->execute([$workerId]);
        return $st->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM salaries WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function generateForPeriod(int $mois, int $annee): int
    {
        $this->pdo->beginTransaction();
        try {
            $workers = $this->pdo->query("SELECT id, salaire_mensuel FROM workers WHERE statut = 'actif'")->fetchAll();

            $stAbs = $this->pdo->prepare(
                "SELECT COUNT(*) AS nb_jours, COALESCE(SUM(retenue), 0) AS total_retenues
                 FROM absences
                 WHERE worker_id = ?
                   AND MONTH(date_absence) = ?
                   AND YEAR(date_absence) = ?
                   AND justifiee = 0
                   AND statut = 'refusee'"
            );

            $stUpsert = $this->pdo->prepare(
                "INSERT INTO salaries (worker_id, mois, annee, salaire_base, jours_absence, retenues, salaire_net, statut)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'a_payer')
                 ON DUPLICATE KEY UPDATE
                   salaire_base = VALUES(salaire_base),
                   jours_absence = VALUES(jours_absence),
                   retenues = VALUES(retenues),
                   salaire_net = VALUES(salaire_net)"
            );

            $count = 0;
            foreach ($workers as $w) {
                $stAbs->execute([(int)$w['id'], $mois, $annee]);
                $abs = $stAbs->fetch();

                $base = (float)$w['salaire_mensuel'];
                $jours = (int)($abs['nb_jours'] ?? 0);
                $retenues = round((float)($abs['total_retenues'] ?? 0), 2);
                $net = max(0.0, round($base - $retenues, 2));

                $stUpsert->execute([(int)$w['id'], $mois, $annee, $base, $jours, $retenues, $net]);
                $count++;
            }

            $this->pdo->commit();
            return $count;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function markPaid(int $id): void
    {
        $st = $this->pdo->prepare("UPDATE salaries SET statut = 'paye' WHERE id = ?");
        $st->execute([$id]);
    }
}
