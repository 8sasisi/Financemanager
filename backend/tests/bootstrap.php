<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Tests must be run from PHP CLI.\n");
    exit(1);
}

$GLOBALS['fm_test_server'] = null;
$GLOBALS['fm_test_pipes'] = [];
$GLOBALS['fm_test_cookie'] = '';
$GLOBALS['fm_test_csrf'] = '';
$GLOBALS['fm_test_checks'] = 0;
register_shutdown_function(static function (): void {
    test_stop_server();
});

function test_database_name(): string
{
    $name = getenv('FINMANAGER_TEST_DB_NAME') ?: '';
    if (!preg_match('/^finmanager_test_[A-Za-z0-9_]{1,48}$/', $name) || $name === 'finmanager_db') {
        throw new RuntimeException(
            'Set FINMANAGER_TEST_DB_NAME to a dedicated database name beginning with finmanager_test_.'
        );
    }
    return $name;
}

function test_pdo(string $database): PDO
{
    $host = getenv('FINMANAGER_TEST_DB_HOST') ?: '127.0.0.1';
    $user = getenv('FINMANAGER_TEST_DB_USER') ?: 'root';
    $password = getenv('FINMANAGER_TEST_DB_PASS');
    if ($password === false) {
        $password = '';
    }

    return new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function test_import_sql(PDO $pdo, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException('Could not read SQL fixture: '.$file);
    }
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\s+IF\s+NOT\s+EXISTS\s+[^;]+;\s*/im', '', $sql);
    $sql = preg_replace('/^\s*USE\s+finmanager_db\s*;\s*/im', '', $sql);

    foreach (explode(';', (string)$sql) as $statement) {
        if (trim($statement) !== '') {
            $pdo->exec($statement);
        }
    }
}

function test_prepare_database(): PDO
{
    $database = test_database_name();
    $pdo = test_pdo($database);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $required = [
        'users', 'business_settings', 'customers', 'suppliers', 'sales', 'sale_items',
        'customer_debts', 'customer_debt_payments', 'supplier_debts',
        'supplier_debt_payments', 'audit_logs', 'login_attempts',
        'password_reset_tokens', 'password_reset_requests',
    ];

    if (count($tables) === 0) {
        $root = dirname(__DIR__, 2);
        test_import_sql($pdo, $root.DIRECTORY_SEPARATOR.'backend'.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'schema.sql');
        test_import_sql($pdo, $root.DIRECTORY_SEPARATOR.'backend'.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'seed.sql');
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    }

    $missing = array_values(array_diff($required, $tables));
    if ($missing) {
        throw new RuntimeException(
            'The test database is partially initialized. Missing tables: '.implode(', ', $missing).
            '. Use a new, empty finmanager_test_* database.'
        );
    }
    return $pdo;
}

function test_start_server(PDO $pdo): void
{
    $socket = @stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) {
        throw new RuntimeException('Could not reserve a local API test port: '.$error);
    }
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    $port = (int)substr((string)$address, strrpos((string)$address, ':') + 1);
    if ($port < 1) {
        throw new RuntimeException('Could not determine the local API test port.');
    }

    $environment = getenv();
    if (!is_array($environment)) {
        $environment = [];
    }
    $environment['FINMANAGER_DB_HOST'] = getenv('FINMANAGER_TEST_DB_HOST') ?: '127.0.0.1';
    $environment['FINMANAGER_DB_NAME'] = test_database_name();
    $environment['FINMANAGER_DB_USER'] = getenv('FINMANAGER_TEST_DB_USER') ?: 'root';
    $testPassword = getenv('FINMANAGER_TEST_DB_PASS');
    $environment['FINMANAGER_DB_PASS'] = $testPassword === false ? '' : $testPassword;
    foreach ([
        'FINMANAGER_SMTP_HOST', 'FINMANAGER_SMTP_PORT', 'FINMANAGER_SMTP_USERNAME',
        'FINMANAGER_SMTP_PASSWORD', 'FINMANAGER_SMTP_ENCRYPTION', 'FINMANAGER_MAIL_FROM',
        'FINMANAGER_MAIL_FROM_NAME', 'FINMANAGER_APP_URL',
    ] as $mailSetting) {
        unset($environment[$mailSetting]);
    }

    $root = dirname(__DIR__, 2);
    $router = $root.DIRECTORY_SEPARATOR.'backend'.DIRECTORY_SEPARATOR.'tests'.DIRECTORY_SEPARATOR.'router.php';
    $command = escapeshellarg(PHP_BINARY).' -S 127.0.0.1:'.$port.' -t '.escapeshellarg($root).' '.escapeshellarg($router);
    $pipes = [];
    $process = proc_open(
        $command,
        [0 => ['pipe', 'r'], 1 => ['file', 'NUL', 'a'], 2 => ['file', 'NUL', 'a']],
        $pipes,
        $root,
        $environment
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start the local PHP API test server.');
    }

    $GLOBALS['fm_test_server'] = $process;
    $GLOBALS['fm_test_pipes'] = $pipes;
    fclose($pipes[0]);

    $ready = false;
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @fsockopen('127.0.0.1', $port, $errno, $error, 0.1);
        if (is_resource($connection)) {
            fclose($connection);
            $ready = true;
            break;
        }
        $status = proc_get_status($process);
        if (!$status['running']) {
            break;
        }
        usleep(100000);
    }
    if (!$ready) {
        test_stop_server();
        throw new RuntimeException('The local API test server did not start.');
    }
    $GLOBALS['fm_test_origin_url'] = 'http://127.0.0.1:'.$port;
    $GLOBALS['fm_test_base_url'] = $GLOBALS['fm_test_origin_url'].'/backend/api/';
    test_router_guard_checks();

    $username = 'test_admin_'.bin2hex(random_bytes(6));
    $password = bin2hex(random_bytes(24));
    $insert = $pdo->prepare(
        "INSERT INTO users(full_name,username,password,role,status) VALUES(?,?,?,'Admin','Active')"
    );
    $insert->execute(['FinManager Integration Test', $username, password_hash($password, PASSWORD_DEFAULT)]);

    [$status, $response] = test_api('POST', 'auth/login.php', [
        'username' => $username,
        'password' => $password,
    ], false);
    test_assert($status === 200 && ($response['success'] ?? false), 'test administrator can sign in');
    $GLOBALS['fm_test_csrf'] = (string)($response['data']['csrf'] ?? '');
    test_assert($GLOBALS['fm_test_csrf'] !== '', 'login returns a CSRF token');
}

function test_api(string $method, string $path, ?array $data = null, bool $csrf = true, ?string $idempotencyKey = null): array
{
    $headers = ['Accept: application/json'];
    if ($GLOBALS['fm_test_cookie'] !== '') {
        $headers[] = 'Cookie: '.$GLOBALS['fm_test_cookie'];
    }
    if ($csrf && $GLOBALS['fm_test_csrf'] !== '') {
        $headers[] = 'X-CSRF-Token: '.$GLOBALS['fm_test_csrf'];
    }
    if ($idempotencyKey !== null) {
        $headers[] = 'Idempotency-Key: '.$idempotencyKey;
    }

    $options = [
        'method' => $method,
        'header' => implode("\r\n", $headers)."\r\n",
        'ignore_errors' => true,
        'timeout' => 10,
    ];
    if ($data !== null) {
        $options['header'] .= "Content-Type: application/json\r\n";
        $options['content'] = json_encode($data, JSON_THROW_ON_ERROR);
    }

    $context = stream_context_create(['http' => $options]);
    $body = @file_get_contents($GLOBALS['fm_test_base_url'].$path, false, $context);
    $responseHeaders = $http_response_header ?? [];
    if ($body === false && !$responseHeaders) {
        throw new RuntimeException('No response from API endpoint '.$path);
    }
    foreach ($responseHeaders as $header) {
        if (preg_match('/^Set-Cookie:\s*([^=]+=[^;]*)/i', $header, $match)) {
            $GLOBALS['fm_test_cookie'] = $match[1];
        }
    }

    $status = 0;
    if (isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', $responseHeaders[0], $match)) {
        $status = (int)$match[1];
    }
    $decoded = json_decode((string)$body, true);
    if (!is_array($decoded)) {
        throw new RuntimeException('API returned invalid JSON for '.$path.' (HTTP '.$status.').');
    }
    return [$status, $decoded];
}

function test_raw_status(string $path): int
{
    $context = stream_context_create(['http' => [
        'method' => 'GET',
        'header' => "Accept: application/json\r\n",
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    @file_get_contents($GLOBALS['fm_test_origin_url'].$path, false, $context);
    $responseHeaders = $http_response_header ?? [];
    if (isset($responseHeaders[0]) && preg_match('/\s(\d{3})\s/', $responseHeaders[0], $match)) {
        return (int)$match[1];
    }
    return 0;
}

function test_router_guard_checks(): void
{
    $blockedPaths = [
        '/backend/database/schema.sql',
        '/backend/config/database.php',
        '/backend/tests/bootstrap.php',
        '/backend/tests/router.php',
        '/backend/api/_dispatch.php',
        '/backend/vendor/autoload.php',
        '/backend/api/unknown.php',
        '/backend/api/%2e%2e/database/schema.sql',
        '/backend/api/../database/schema.sql',
    ];
    foreach ($blockedPaths as $path) {
        test_assert(test_raw_status($path) === 404, 'test router blocks '.$path);
    }
}

function test_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    $GLOBALS['fm_test_checks']++;
    fwrite(STDOUT, "PASS: {$message}\n");
}

function test_status(array $result, int $expected, string $message): void
{
    test_assert($result[0] === $expected, $message.' (expected HTTP '.$expected.', got '.$result[0].')');
}

function test_success(array $result, string $message): array
{
    test_assert($result[0] >= 200 && $result[0] < 300 && ($result[1]['success'] ?? false), $message);
    return $result[1]['data'] ?? [];
}

function test_unique(string $prefix): string
{
    return $prefix.'-'.bin2hex(random_bytes(5));
}

function test_finish(): void
{
    fwrite(STDOUT, 'Completed '.(int)$GLOBALS['fm_test_checks']." assertions.\n");
}

function test_stop_server(): void
{
    $process = $GLOBALS['fm_test_server'] ?? null;
    if (is_resource($process)) {
        @proc_terminate($process);
        foreach ($GLOBALS['fm_test_pipes'] ?? [] as $pipe) {
            if (is_resource($pipe)) {
                @fclose($pipe);
            }
        }
        @proc_close($process);
        $GLOBALS['fm_test_server'] = null;
        $GLOBALS['fm_test_pipes'] = [];
    }
}
