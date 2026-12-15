<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

function db_check_out(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

$connected = false;
$schemaReady = false;
$writeTest = false;
$missing = [];

try {
    require_once __DIR__ . '/db.php';
    $pdo = bajaji_db();
    $connected = true;

    $tables = array_map('strtolower', $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    $required = ['users','driver_profiles','ride_requests','driver_locations','bookings','notifications'];
    $missing = array_values(array_diff($required, $tables));
    $schemaReady = count($missing) === 0;

    // Verify actual INSERT permission without retaining a test record.
    // The transaction is always rolled back, so no production data is changed.
    if ($schemaReady && in_array('audit_logs', $tables, true)) {
        $pdo->beginTransaction();
        $test = $pdo->prepare(
            "INSERT INTO audit_logs(actor_user_id, actor_role, action, entity_type, entity_id, details, ip_address)
             VALUES(NULL, 'system', 'database_write_test', NULL, NULL, NULL, NULL)"
        );
        $test->execute();
        $pdo->rollBack();
        $writeTest = true;
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('PRIMONIZER BAJAJI database check: ' . $e->getMessage());
}

$ok = $connected && $schemaReady && $writeTest;
db_check_out([
    'ok' => $ok,
    'service' => 'PRIMONIZER BAJAJI database',
    'database_connected' => $connected,
    'schema_ready' => $schemaReady,
    'write_test' => $writeTest,
    'required_tables_missing' => $missing,
    'message' => !$connected
        ? 'Database connection failed. Check the private server configuration and hosting database status.'
        : (!$schemaReady
            ? 'Database connected, but required tables are missing. Run the protected setup/import once.'
            : (!$writeTest
                ? 'Database is connected and tables exist, but the write-permission test failed.'
                : 'Database connection, required tables, and write-permission test are all ready.'))
], $ok ? 200 : 503);
