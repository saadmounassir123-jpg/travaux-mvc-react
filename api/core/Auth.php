<?php
/**
 * Gestion des sessions PHP, authentification et contrôle d'accès par rôle.
 */

class Auth
{
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('LOCAOUVRIERS_SESSID');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function loginUser(array $user): array
    {
        self::initSession();
        session_regenerate_id(true);

        $sessionUser = [
            'id'        => (int)$user['id'],
            'nom'       => $user['nom'],
            'email'     => $user['email'],
            'telephone' => $user['telephone'] ?? '',
            'adresse'   => $user['adresse'] ?? '',
            'role'      => $user['role'],
            'statut'    => $user['statut'] ?? 'actif',
        ];

        $_SESSION['user'] = $sessionUser;
        return $sessionUser;
    }

    public static function logout(): void
    {
        self::initSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'] ?? '',
                $params['secure'] ?? false,
                $params['httponly'] ?? true
            );
        }
        session_destroy();
    }

    public static function user(): ?array
    {
        self::initSession();
        if (empty($_SESSION['user']['id'])) {
            return null;
        }

        // Vérifie en base que le compte existe toujours et n'est pas suspendu
        $pdo = Database::getConnection();
        $st = $pdo->prepare('SELECT id, nom, email, telephone, adresse, role, statut FROM users WHERE id = ?');
        $st->execute([(int)$_SESSION['user']['id']]);
        $fresh = $st->fetch();

        if (!$fresh || $fresh['statut'] !== 'actif') {
            self::logout();
            return null;
        }

        $fresh['id'] = (int)$fresh['id'];
        $_SESSION['user'] = $fresh;
        return $fresh;
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if (!$user) {
            Response::error('Authentification requise. Veuillez vous connecter.', 401);
        }
        return $user;
    }

    public static function requireRole(string|array $roles): array
    {
        $user = self::requireAuth();
        $allowed = is_array($roles) ? $roles : [$roles];

        if (!in_array($user['role'], $allowed, true)) {
            Response::error('Accès refusé : vous n\'avez pas les droits nécessaires.', 403);
        }
        return $user;
    }
}
