<?php
declare(strict_types=1);

/**
 * Shared PDO connection for BajajiConnect.
 * Credentials are entered once through the protected server-side setup page.
 * The generated api/db-config.php is excluded from future FTP deployments.
 */
function bajaji_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $config = __DIR__ . '/db-config.php';
    if (!is_file($config)) {
        throw new RuntimeException('Database configuration is missing. Open the one-time database setup page.');
    }

    require $config;
    $host = trim((string)($DB_HOST ?? ''));
    $name = trim((string)($DB_NAME ?? ''));
    $user = trim((string)($DB_USER ?? ''));
    $pass = (string)($DB_PASSWORD ?? '');

    if ($host === '' || $name === '' || $user === '') {
        throw new RuntimeException('Database configuration is incomplete.');
    }

    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 10,
    ]);
    return $pdo;
}
