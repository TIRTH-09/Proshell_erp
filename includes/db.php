<?php
/**
 * ProShell ERP – Database Connection (PDO)
 * 
 * Returns a singleton PDO instance.
 * Usage in any file:
 *   require_once __DIR__ . '/../includes/db.php';
 *   $db = getDB();
 */

require_once __DIR__ . '/../config/config.php';

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // Use real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log the real error but show a generic message to the user
            error_log('[ProShell ERP] DB Connection failed: ' . $e->getMessage());
            die(json_encode([
                'error' => 'Database connection failed. Please contact the administrator.'
            ]));
        }
    }

    return $pdo;
}
