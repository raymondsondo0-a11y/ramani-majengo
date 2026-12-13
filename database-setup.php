<?php
declare(strict_types=1);

/*
 * BajajiConnect one-time database setup.
 * The database password is sent only to this HTTPS server, tested, then saved
 * as a private PHP config file. It is never written to GitHub or displayed.
 */
$configPath = __DIR__ . '/api/db-config.php';
$lockPath = __DIR__ . '/api/.db-setup-complete';
// An older deployment may already have generated db-config.php from GitHub Secrets.
// Allow the owner to replace it once; the separate marker locks future visits.
$locked = is_file($lockPath);
$message = '';
$messageType = 'info';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Strict',
        'path' => '/',
    ]);
    session_start();
}

if (empty($_SESSION['bajaji_setup_token'])) {
    $_SESSION['bajaji_setup_token'] = bin2hex(random_bytes(32));
}

// One-time schema import: uses the private DB config saved by the first setup.
$schemaLockPath = __DIR__ . '/api/.schema-import-complete';
$schemaImported = is_file($schemaLockPath);
if ($locked && !$schemaImported && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_schema') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (!$https || !hash_equals($_SESSION['bajaji_setup_token'], (string)($_POST['setup_token'] ?? ''))) {
        $message = 'Ombi halijathibitishwa. Refresh ukurasa ujaribu tena.';
        $messageType = 'error';
    } else {
        $importStage = 'kuangalia faili za setup';
        try {
            $config = __DIR__ . '/api/db-config.php';
            $sqlFile = __DIR__ . '/database/bajajiconnect.sql';
            if (!is_file($config) || !is_file($sqlFile)) {
                throw new RuntimeException('Required setup files are missing.');
            }
            $importStage = 'kusoma taarifa za database';
            require $config;
            $host = (string)($DB_HOST ?? '');
            $name = (string)($DB_NAME ?? '');
            $user = (string)($DB_USER ?? '');
            $pass = (string)($DB_PASSWORD ?? '');
            if ($host === '' || $name === '' || $user === '') {
                throw new RuntimeException('Database configuration is incomplete.');
            }
            $importStage = 'kuunganisha database kwa ajili ya import';
            $pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 15,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $importStage = 'kusoma database/bajajiconnect.sql';
            if (!is_readable($sqlFile)) {
                throw new RuntimeException('SQL schema file is not readable.');
            }
            $sql = file_get_contents($sqlFile);
            if ($sql === false || trim($sql) === '') {
                throw new RuntimeException('SQL schema file is empty or unreadable.');
            }
            // This project schema contains ordinary CREATE TABLE statements only.
            // Remove whole-line SQL comments, then execute each statement separately.
            $importStage = 'kuandaa SQL statements';
            $sql = preg_replace('/^\\s*--.*$/m', '', $sql);
            $statements = array_filter(array_map('trim', explode(';', (string)$sql)));
            $importStage = 'kutengeneza tables kwenye database';
            foreach ($statements as $statement) {
                if ($statement !== '') $pdo->exec($statement);
            }
            $importStage = 'kuhakiki tables sita';
            $required = ['users','driver_profiles','ride_requests','driver_locations','bookings','notifications'];
            // SHOW TABLES is more compatible across shared-hosting MySQL/PDO versions
            // than preparing SHOW TABLES LIKE ? with a bound parameter.
            $existingTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN, 0);
            $existingTables = array_map('strtolower', $existingTables);
            $missing = array_values(array_diff($required, $existingTables));
            if ($missing) {
                throw new RuntimeException('Schema import did not create every required table.');
            }
            $importStage = 'kufunga import ya mara moja';
            $handle = @fopen($schemaLockPath, 'x');
            if ($handle === false) {
                if (!is_file($schemaLockPath)) throw new RuntimeException('Could not lock schema installer.');
            } else {
                fwrite($handle, 'completed');
                fclose($handle);
                @chmod($schemaLockPath, 0600);
            }
            $schemaImported = true;
            unset($pass, $DB_PASSWORD, $pdo, $sql);
            $message = 'Imefanikiwa! Tables zote sita za BajajiConnect zimetengenezwa kwenye database.';
            $messageType = 'success';
        } catch (Throwable $e) {
            // Show only a safe stage label and exception type; never expose SQL text or credentials.
            $errorType = (new ReflectionClass($e))->getShortName();
            $message = 'Import imeshindikana wakati wa hatua: ' . $importStage . '. Aina ya hitilafu: ' . $errorType . '. Tuma ujumbe huu ili turekebishe chanzo.';
            $messageType = 'error';
        }
    }
}

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if (!$https) {
        $message = 'Tafadhali fungua ukurasa huu kwa HTTPS kabla ya kuweka password.';
        $messageType = 'error';
    } elseif (!hash_equals($_SESSION['bajaji_setup_token'], (string)($_POST['setup_token'] ?? ''))) {
        $message = 'Ombi halijathibitishwa. Refresh ukurasa ujaribu tena.';
        $messageType = 'error';
    } else {
        $password = (string)($_POST['db_password'] ?? '');

        if ($password === '') {
            $message = 'Weka password ya database.';
            $messageType = 'error';
        } else {
            $host = 'sql102.infinityfree.com';
            $name = 'if0_41484679_bajajiconnect';
            $user = 'if0_41484679';

            try {
                $pdo = new PDO(
                    "mysql:host={$host};dbname={$name};charset=utf8mb4",
                    $user,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_TIMEOUT => 10,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
                $pdo->query('SELECT 1');

                $apiDir = __DIR__ . '/api';
                if (!is_dir($apiDir) || !is_writable($apiDir)) {
                    throw new RuntimeException('Server cannot write the private API configuration.');
                }

                $values = [
                    'host' => base64_encode($host),
                    'name' => base64_encode($name),
                    'user' => base64_encode($user),
                    'pass' => base64_encode($password),
                ];
                $php = "<?php\n"
                    . '$DB_HOST = base64_decode(' . var_export($values['host'], true) . ");\n"
                    . '$DB_NAME = base64_decode(' . var_export($values['name'], true) . ");\n"
                    . '$DB_USER = base64_decode(' . var_export($values['user'], true) . ");\n"
                    . '$DB_PASSWORD = base64_decode(' . var_export($values['pass'], true) . ");\n"
                    . "unset(\$values);\n";

                // Exclusive create prevents a second request from replacing an existing config.
                $tempPath = $configPath . '.' . bin2hex(random_bytes(8)) . '.tmp';
                $written = @file_put_contents($tempPath, $php, LOCK_EX);
                if ($written === false || $written !== strlen($php)) {
                    @unlink($tempPath);
                    throw new RuntimeException('The server could not save the configuration file.');
                }
                @chmod($tempPath, 0600);
                if (!@rename($tempPath, $configPath)) {
                    @unlink($tempPath);
                    throw new RuntimeException('The server could not activate the database configuration.');
                }

                // Persistent lock survives future deployments if the installer is re-uploaded.
                $lockHandle = @fopen($lockPath, 'x');
                if ($lockHandle !== false) {
                    fwrite($lockHandle, 'completed');
                    fclose($lockHandle);
                    @chmod($lockPath, 0600);
                }
                $locked = true;
                unset($password, $values, $php, $pdo);
                $_SESSION = [];
                if (ini_get('session.use_cookies')) {
                    $params = session_get_cookie_params();
                    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
                }
                session_destroy();

                // Remove the installer itself. The existing config also locks it if unlink is denied.
                $removed = @unlink(__FILE__);
                $message = $removed
                    ? 'Imefanikiwa! Database imeunganishwa na ukurasa wa setup umejifuta.'
                    : 'Imefanikiwa! Database imeunganishwa. Setup imefungwa na haitaruhusu matumizi tena.';
                $messageType = 'success';
            } catch (Throwable $e) {
                unset($password);
                $message = 'Imeshindikana kuunganisha database. Hakiki password yako ya InfinityFree kisha ujaribu tena. Password haijahifadhiwa.';
                $messageType = 'error';
            }
        }
    }
}

if (is_file($lockPath)) {
    $locked = true;
}
?><!doctype html>
<html lang="sw">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>BajajiConnect · Database Setup</title>
<style>
:root{color-scheme:light;font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f6f8;color:#18212b}
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:22px}
main{width:min(100%,440px);background:#fff;border:1px solid #e6e9ed;border-radius:22px;padding:28px;box-shadow:0 18px 55px #17212b0d}
.mark{width:46px;height:46px;border-radius:14px;background:#eaf4ef;color:#167348;display:grid;place-items:center;font-size:22px;font-weight:800}
h1{font-size:23px;letter-spacing:-.5px;margin:20px 0 8px}p{color:#64717e;line-height:1.55;font-size:14px}
label{display:block;font-size:13px;font-weight:700;margin:22px 0 8px}
input{width:100%;border:1px solid #ccd3da;border-radius:12px;padding:14px;font-size:16px;outline:none}
input:focus{border-color:#27865c;box-shadow:0 0 0 3px #27865c1c}
button{width:100%;border:0;border-radius:12px;background:#176b48;color:white;padding:14px;font-weight:700;font-size:15px;margin-top:15px;cursor:pointer}
.notice{border-radius:12px;padding:13px;font-size:13px;line-height:1.5;margin:18px 0}
.info{background:#f1f4f6;color:#53616e}.error{background:#fff0ee;color:#a52c20}.success{background:#eaf7ef;color:#176b48}
small{display:block;color:#7b8792;line-height:1.5;margin-top:18px}
</style>
</head>
<body>
<main>
<div class="mark">B</div>
<h1>BajajiConnect database setup</h1>
<p>Ukurasa huu unaunganisha website na database yako ya InfinityFree. Unahitaji kuweka database password mara moja tu.</p>
<?php if ($message !== ''): ?>
<div class="notice <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if ($locked): ?>
<div class="notice success">Database connection imekamilika.</div>
<?php if (!$schemaImported): ?>
<p>Hatua ya mwisho: bonyeza hapa kutengeneza tables sita za BajajiConnect moja kwa moja. Hakuna taarifa za mfano zitakazoingizwa.</p>
<form method="post" action="" autocomplete="off">
<input type="hidden" name="action" value="import_schema">
<input type="hidden" name="setup_token" value="<?= htmlspecialchars($_SESSION['bajaji_setup_token'], ENT_QUOTES, 'UTF-8') ?>">
<button type="submit">Import database tables automatically</button>
</form>
<?php else: ?>
<div class="notice success">Schema tayari imewekwa. Tables zote sita zimethibitishwa; import imefungwa.</div>
<?php endif; ?>
<?php else: ?>
<form method="post" action="" autocomplete="off">
<input type="hidden" name="setup_token" value="<?= htmlspecialchars($_SESSION['bajaji_setup_token'], ENT_QUOTES, 'UTF-8') ?>">
<label for="db_password">Database password</label>
<input id="db_password" name="db_password" type="password" required autocomplete="new-password" placeholder="Ingiza password ya MySQL">
<button type="submit">Unganisha database</button>
</form>
<small>Password itatumwa kwa HTTPS, itajaribiwa kwanza, kisha kuhifadhiwa kwenye faili ya private server. Haitatumwa GitHub wala kuonyeshwa tena.</small>
<?php endif; ?>
</main>
</body>
</html>
