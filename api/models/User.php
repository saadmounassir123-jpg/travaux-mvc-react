<?php
/**
 * Modèle User : accès PDO à la table `users`.
 */

class User
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $st = $this->pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $st->execute([$email]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT id, nom, email, telephone, adresse, role, statut, created_at FROM users WHERE id = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $st = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ? AND id != ?');
            $st->execute([$email, $excludeId]);
        } else {
            $st = $this->pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
            $st->execute([$email]);
        }
        return (int)$st->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO users (nom, email, mot_de_passe, telephone, adresse, role, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $data['nom'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['telephone'] ?? null,
            $data['adresse'] ?? null,
            $data['role'] ?? 'client',
            $data['statut'] ?? 'actif',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProfile(int $id, array $data): void
    {
        if (!empty($data['password'])) {
            $st = $this->pdo->prepare(
                'UPDATE users SET nom = ?, telephone = ?, adresse = ?, mot_de_passe = ? WHERE id = ?'
            );
            $st->execute([
                $data['nom'],
                $data['telephone'] ?? null,
                $data['adresse'] ?? null,
                password_hash($data['password'], PASSWORD_DEFAULT),
                $id,
            ]);
        } else {
            $st = $this->pdo->prepare(
                'UPDATE users SET nom = ?, telephone = ?, adresse = ? WHERE id = ?'
            );
            $st->execute([
                $data['nom'],
                $data['telephone'] ?? null,
                $data['adresse'] ?? null,
                $id,
            ]);
        }
    }

    public function getAllClients(): array
    {
        $st = $this->pdo->query(
            "SELECT id, nom, email, telephone, adresse, statut, DATE_FORMAT(created_at, '%Y-%m-%d') AS created_at
             FROM users
             WHERE role = 'client'
             ORDER BY created_at DESC, id DESC"
        );
        return $st->fetchAll();
    }

    public function toggleClientStatus(int $id): ?array
    {
        $st = $this->pdo->prepare("SELECT id, statut FROM users WHERE id = ? AND role = 'client'");
        $st->execute([$id]);
        $client = $st->fetch();
        if (!$client) {
            return null;
        }

        $newStatus = $client['statut'] === 'actif' ? 'suspendu' : 'actif';
        $up = $this->pdo->prepare('UPDATE users SET statut = ? WHERE id = ?');
        $up->execute([$newStatus, $id]);

        return $this->findById($id);
    }
}
