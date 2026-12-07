<?php
/**
 * Modèle Worker : accès PDO à la table `workers` (jointure `users` et `trades`).
 */

class Worker
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAll(): array
    {
        $st = $this->pdo->query(
            'SELECT w.id, w.user_id, w.trade_id, w.specialites, w.salaire_mensuel, w.statut,
                    u.nom, u.email, u.telephone, t.nom AS metier
             FROM workers w
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             ORDER BY u.nom ASC'
        );
        return $st->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT w.id, w.user_id, w.trade_id, w.specialites, w.salaire_mensuel, w.statut,
                    u.nom, u.email, u.telephone, t.nom AS metier
             FROM workers w
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             WHERE w.id = ?
             LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function findByUserId(int $userId): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT w.id, w.user_id, w.trade_id, w.specialites, w.salaire_mensuel, w.statut,
                    u.nom, u.email, u.telephone, t.nom AS metier
             FROM workers w
             JOIN users u ON u.id = w.user_id
             JOIN trades t ON t.id = w.trade_id
             WHERE w.user_id = ?
             LIMIT 1'
        );
        $st->execute([$userId]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function getAvailableForPeriod(int $tradeId, string $start, string $end): array
    {
        $st = $this->pdo->prepare(
            "SELECT w.id, u.nom
             FROM workers w
             JOIN users u ON u.id = w.user_id
             WHERE w.trade_id = ?
               AND w.statut = 'actif'
               AND u.statut = 'actif'
               AND w.id NOT IN (
                   SELECT worker_id FROM assignments WHERE date_mission BETWEEN ? AND ?
               )
               AND w.id NOT IN (
                   SELECT worker_id FROM absences WHERE date_absence BETWEEN ? AND ?
               )
             ORDER BY u.nom ASC"
        );
        $st->execute([$tradeId, $start, $end, $start, $end]);
        return $st->fetchAll();
    }

    public function getAvailableReplacement(int $tradeId, string $date, int $excludeWorkerId): array
    {
        $st = $this->pdo->prepare(
            "SELECT w.id, u.nom
             FROM workers w
             JOIN users u ON u.id = w.user_id
             WHERE w.trade_id = ?
               AND w.statut = 'actif'
               AND u.statut = 'actif'
               AND w.id != ?
               AND w.id NOT IN (SELECT worker_id FROM assignments WHERE date_mission = ?)
               AND w.id NOT IN (SELECT worker_id FROM absences WHERE date_absence = ?)
             ORDER BY u.nom ASC"
        );
        $st->execute([$tradeId, $excludeWorkerId, $date, $date]);
        return $st->fetchAll();
    }

    public function create(array $data): int
    {
        $this->pdo->beginTransaction();
        try {
            $userModel = new User($this->pdo);
            $userId = $userModel->create([
                'nom'       => $data['nom'],
                'email'     => $data['email'],
                'password'  => $data['password'],
                'telephone' => $data['telephone'] ?? null,
                'role'      => 'ouvrier',
                'statut'    => $data['statut'] === 'inactif' ? 'suspendu' : 'actif',
            ]);

            $st = $this->pdo->prepare(
                'INSERT INTO workers (user_id, trade_id, specialites, salaire_mensuel, statut)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $st->execute([
                $userId,
                $data['trade_id'],
                $data['specialites'] ?? '',
                $data['salaire_mensuel'],
                $data['statut'] ?? 'actif',
            ]);
            $workerId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $workerId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, int $userId, array $data): void
    {
        $this->pdo->beginTransaction();
        try {
            $userStatut = $data['statut'] === 'inactif' ? 'suspendu' : 'actif';
            if (!empty($data['password'])) {
                $stU = $this->pdo->prepare(
                    'UPDATE users SET nom = ?, telephone = ?, mot_de_passe = ?, statut = ? WHERE id = ?'
                );
                $stU->execute([
                    $data['nom'],
                    $data['telephone'] ?? null,
                    password_hash($data['password'], PASSWORD_DEFAULT),
                    $userStatut,
                    $userId,
                ]);
            } else {
                $stU = $this->pdo->prepare(
                    'UPDATE users SET nom = ?, telephone = ?, statut = ? WHERE id = ?'
                );
                $stU->execute([
                    $data['nom'],
                    $data['telephone'] ?? null,
                    $userStatut,
                    $userId,
                ]);
            }

            $stW = $this->pdo->prepare(
                'UPDATE workers SET trade_id = ?, specialites = ?, salaire_mensuel = ?, statut = ? WHERE id = ?'
            );
            $stW->execute([
                $data['trade_id'],
                $data['specialites'] ?? '',
                $data['salaire_mensuel'],
                $data['statut'],
                $id,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function hasActiveAssignments(int $id): bool
    {
        $st = $this->pdo->prepare(
            "SELECT COUNT(*) FROM assignments WHERE worker_id = ? AND statut IN ('planifiee', 'en_cours')"
        );
        $st->execute([$id]);
        return (int)$st->fetchColumn() > 0;
    }

    public function deleteByUserId(int $userId): void
    {
        $st = $this->pdo->prepare('DELETE FROM users WHERE id = ?');
        $st->execute([$userId]);
    }
}
