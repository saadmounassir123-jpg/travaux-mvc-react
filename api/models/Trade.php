<?php
/**
 * Modèle Trade : accès PDO à la table `trades`.
 */

class Trade
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAll(): array
    {
        $st = $this->pdo->query(
            "SELECT t.id, t.nom, t.tarif_journalier,
                    (SELECT COUNT(*) FROM workers w WHERE w.trade_id = t.id AND w.statut = 'actif') AS workers
             FROM trades t
             ORDER BY t.nom ASC"
        );
        return $st->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT id, nom, tarif_journalier FROM trades WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function nameExists(string $nom, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $st = $this->pdo->prepare('SELECT COUNT(*) FROM trades WHERE LOWER(nom) = LOWER(?) AND id != ?');
            $st->execute([$nom, $excludeId]);
        } else {
            $st = $this->pdo->prepare('SELECT COUNT(*) FROM trades WHERE LOWER(nom) = LOWER(?)');
            $st->execute([$nom]);
        }
        return (int)$st->fetchColumn() > 0;
    }

    public function create(string $nom, float $tarif): int
    {
        $st = $this->pdo->prepare('INSERT INTO trades (nom, tarif_journalier) VALUES (?, ?)');
        $st->execute([$nom, $tarif]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, string $nom, float $tarif): void
    {
        $st = $this->pdo->prepare('UPDATE trades SET nom = ?, tarif_journalier = ? WHERE id = ?');
        $st->execute([$nom, $tarif, $id]);
    }

    public function hasDependencies(int $id): bool
    {
        $st1 = $this->pdo->prepare('SELECT COUNT(*) FROM workers WHERE trade_id = ?');
        $st1->execute([$id]);
        if ((int)$st1->fetchColumn() > 0) {
            return true;
        }

        $st2 = $this->pdo->prepare('SELECT COUNT(*) FROM reservations WHERE trade_id = ?');
        $st2->execute([$id]);
        return (int)$st2->fetchColumn() > 0;
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM trades WHERE id = ?');
        $st->execute([$id]);
    }
}
