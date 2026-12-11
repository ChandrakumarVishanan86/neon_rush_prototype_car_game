<?php
/**
 * NEON RUSH - Database connection (PDO)
 *
 * Credentials are read from environment variables when set, otherwise
 * from the defaults below (WAMP defaults: user "root", empty password).
 * This file is server-side only and must never be sent to the browser.
 */

declare(strict_types=1);

function nr_db_config(): array
{
    return [
        'host'     => getenv('NR_DB_HOST') ?: '127.0.0.1',
        'port'     => (int) (getenv('NR_DB_PORT') ?: 3306),
        'database' => getenv('NR_DB_NAME') ?: 'neon_rush',
        'username' => getenv('NR_DB_USER') ?: 'root',
        'password' => getenv('NR_DB_PASS') ?: '',
        'charset'  => 'utf8mb4',
    ];
}

/**
 * Returns a shared PDO instance. Throws RuntimeException on failure
 * with a safe (non-sensitive) message; details go to the error log.
 */
function nr_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = nr_db_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'],
        $c['port'],
        $c['database'],
        $c['charset']
    );

    try {
        $pdo = new PDO($dsn, $c['username'], $c['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('[NEON RUSH] DB connection failed: ' . $e->getMessage());
        throw new RuntimeException('Database connection is unavailable. Please try again later.');
    }

    return $pdo;
}
