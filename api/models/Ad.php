<?php
/**
 * Modèle Ad : accès PDO à la table `ads`.
 */

class Ad
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function getAll(): array
    {
        $st = $this->pdo->query(
            'SELECT id, titre, image, emplacement, date_debut, date_fin, affichages, actif, created_at
             FROM ads
             ORDER BY created_at DESC, id DESC'
        );
        $rows = $st->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            $row['affichages'] = (int)$row['affichages'];
            $row['actif'] = (bool)$row['actif'];
        }
        return $rows;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM ads WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch();
        if (!$row) {
            return null;
        }
        $row['id'] = (int)$row['id'];
        $row['affichages'] = (int)$row['affichages'];
        $row['actif'] = (bool)$row['actif'];
        return $row;
    }

    public function create(array $data): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO ads (titre, image, emplacement, date_debut, date_fin, affichages, actif)
             VALUES (?, ?, ?, ?, ?, 0, 1)'
        );
        $st->execute([
            $data['titre'],
            $data['image'] ?? null,
            $data['emplacement'],
            $data['date_debut'],
            $data['date_fin'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function toggle(int $id): ?array
    {
        $ad = $this->findById($id);
        if (!$ad) {
            return null;
        }
        $newActif = $ad['actif'] ? 0 : 1;
        $st = $this->pdo->prepare('UPDATE ads SET actif = ? WHERE id = ?');
        $st->execute([$newActif, $id]);
        return $this->findById($id);
    }

    public function delete(int $id): void
    {
        $st = $this->pdo->prepare('DELETE FROM ads WHERE id = ?');
        $st->execute([$id]);
    }
}
