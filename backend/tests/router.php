<?php
declare(strict_types=1);

function deny_test_request(): never
{
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'success' => false,
        'message' => 'Not found',
        'errors' => (object)[],
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$requestUri = (string)($_SERVER['REQUEST_URI'] ?? '');
$path = parse_url($requestUri, PHP_URL_PATH);
if (!is_string($path) || $path === '' || $path[0] !== '/'
    || str_contains($path, '%') || str_contains($path, '\\') || str_contains($path, "\0")) {
    deny_test_request();
}

foreach (explode('/', $path) as $segment) {
    if ($segment === '.' || $segment === '..') {
        deny_test_request();
    }
}

$allowedPaths = [
    '/backend/api/auth/login.php',
    '/backend/api/auth/logout.php',
    '/backend/api/auth/me.php',
    '/backend/api/auth/password-reset-request.php',
    '/backend/api/auth/password-reset.php',
    '/backend/api/customer-debts/index.php',
    '/backend/api/customer-debts/payment.php',
    '/backend/api/customer-debts/payments.php',
    '/backend/api/customer-debts/show.php',
    '/backend/api/customers/create.php',
    '/backend/api/customers/delete.php',
    '/backend/api/customers/index.php',
    '/backend/api/customers/show.php',
    '/backend/api/customers/update.php',
    '/backend/api/dashboard/debts-overview.php',
    '/backend/api/dashboard/recent-sales.php',
    '/backend/api/dashboard/sales-chart.php',
    '/backend/api/dashboard/summary.php',
    '/backend/api/reports/customer-debts.php',
    '/backend/api/reports/payments.php',
    '/backend/api/reports/sales.php',
    '/backend/api/reports/supplier-debts.php',
    '/backend/api/sales/create.php',
    '/backend/api/sales/index.php',
    '/backend/api/sales/show.php',
    '/backend/api/settings/index.php',
    '/backend/api/settings/update.php',
    '/backend/api/supplier-debts/create.php',
    '/backend/api/supplier-debts/index.php',
    '/backend/api/supplier-debts/payment.php',
    '/backend/api/supplier-debts/payments.php',
    '/backend/api/supplier-debts/show.php',
    '/backend/api/suppliers/create.php',
    '/backend/api/suppliers/delete.php',
    '/backend/api/suppliers/index.php',
    '/backend/api/suppliers/show.php',
    '/backend/api/suppliers/update.php',
    '/backend/api/users/create.php',
    '/backend/api/users/index.php',
    '/backend/api/users/status.php',
    '/backend/api/users/update.php',
];

if (!in_array($path, $allowedPaths, true)) {
    deny_test_request();
}

$projectRoot = realpath(dirname(__DIR__, 2));
if ($projectRoot === false) {
    deny_test_request();
}
$apiRoot = realpath($projectRoot.DIRECTORY_SEPARATOR.'backend'.DIRECTORY_SEPARATOR.'api');
$relativePath = ltrim(str_replace('/', DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
$expectedTarget = $projectRoot.DIRECTORY_SEPARATOR.$relativePath;
$target = realpath($expectedTarget);
if ($apiRoot === false || $target === false
    || !str_starts_with($target, $apiRoot.DIRECTORY_SEPARATOR)
    || strcasecmp($target, $expectedTarget) !== 0
    || basename($target) === '_dispatch.php'
    || strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php') {
    deny_test_request();
}

$_SERVER['SCRIPT_FILENAME'] = $target;
$_SERVER['SCRIPT_NAME'] = $path;
$_SERVER['PHP_SELF'] = $path;
require $target;
exit;
