<?php
/**
 * Central PDO Database Connection
 *
 * Uses a single shared PDO instance per HTTP request so connection code is
 * never duplicated across pages. Enforces native prepared statements to
 * prevent SQL injection.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns the shared PDO database connection.
 */
function get_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('[Spice Garden DB Error] ' . $e->getMessage());

        http_response_code(503);
        if (APP_DEBUG) {
            exit('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        exit(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Unavailable</title>' .
            '<style>body{font-family:system-ui,sans-serif;background:#F7F5EF;color:#20251F;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}' .
            '.box{background:#fff;border-radius:14px;padding:32px;max-width:480px;box-shadow:0 12px 30px rgba(0,0,0,.08);text-align:center;border-top:4px solid #245B43;}' .
            'h1{margin:0 0 12px;color:#245B43;font-size:1.5rem;}p{line-height:1.6;color:#555;}</style></head>' .
            '<body><div class="box"><h1>Spice Garden is Temporarily Unavailable</h1>' .
            '<p>We could not connect to the database. Please make sure MySQL is running in XAMPP and that <code>database/database.sql</code> has been imported.</p>' .
            '</div></body></html>'
        );
    }

    return $pdo;
}

