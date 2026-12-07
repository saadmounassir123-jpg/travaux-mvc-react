<?php
/**
 * Configuration et connexion PDO à MySQL (UTF8MB4, exceptions activées).
 * Modifiez uniquement les constantes ci-dessous selon votre environnement XAMPP/WAMP.
 */

define('DB_HOST', '127.0.0.1'); // Utiliser 127.0.0.1 pour que le port soit bien pris en compte
define('DB_PORT', 3307);        // Port MySQL XAMPP configuré sur 3307
define('DB_NAME', 'locaouvriers');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Origines autorisées pour CORS (React Vite)
define('CORS_ALLOWED_ORIGINS', [
    'http://localhost:5173',
    'http://127.0.0.1:5173',
]);

class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME,
                DB_CHARSET
            );

            self::$pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }

        return self::$pdo;
    }
}
