<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {
    require_once __DIR__ . '/db.php';
    $pdo = bajaji_db();
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $required = ['users','driver_profiles','ride_requests','driver_locations','bookings','notifications'];
    $missing = array_values(array_diff($required, $tables));

    echo json_encode([
        'ok' => count($missing) === 0,
        'service' => 'BajajiConnect database',
        'database_connected' => true,
        'schema_ready' => count($missing) === 0,
        'required_tables_missing' => $missing,
        'message' => count($missing) === 0
            ? 'Database and BajajiConnect tables are ready.'
            : 'Database connected. Import database/bajajiconnect.sql in phpMyAdmin to create the required tables.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'ok' => false,
        'service' => 'BajajiConnect database',
        'database_connected' => false,
        'message' => 'Database connection failed. Check the private server configuration and hosting database status.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
