<?php
/**
 * PDO singleton with graceful error handling.
 * All database access should go through db().
 *
 * Config file (first existing path wins):
 *   1) public/config/config.local.php — optional override (copy from config.php; gitignored recommended)
 *   2) public/config/config.php       — primary for this repo layout
 *   3) config/config.php              — project root (if you keep a single config there only)
 */

declare(strict_types=1);

$dbConfigCandidates = [
    __DIR__ . '/../config/config.local.php',
    __DIR__ . '/../config/config.php',
    __DIR__ . '/../../config/config.php',
];

$dbConfigLoaded = false;
foreach ($dbConfigCandidates as $cfgPath) {
    if (is_file($cfgPath)) {
        require_once $cfgPath;
        $dbConfigLoaded = true;
        break;
    }
}

if (!$dbConfigLoaded) {
    throw new RuntimeException(
        'No config file found. Add public/config/config.php (see public/config/config.local.php.example).'
    );
}

if (!defined('DB_HOST') || !defined('DB_NAME') || !defined('DB_USER') || !defined('DB_PASS')) {
    throw new RuntimeException('Config must define DB_HOST, DB_NAME, DB_USER, DB_PASS.');
}

/**
 * @return PDO
 * @throws PDOException if connection fails (caller should catch for UI)
 */
function db(): PDO
{
    /** @var PDO|null $pdo */
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbName = trim((string) DB_NAME);
    if ($dbName === '' || strcasecmp($dbName, 'YOUR_DATABASE_NAME') === 0) {
        throw new PDOException(
            'Database not configured: replace DB_NAME in public/config/config.php with your real MySQL ' .
            'database name (the value YOUR_DATABASE_NAME is only a placeholder and will not connect).'
        );
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        $dbName
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/**
 * Returns true if PDO connection can be established (for optional UI parts).
 */
function db_is_available(): bool
{
    try {
        db()->query('SELECT 1');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
