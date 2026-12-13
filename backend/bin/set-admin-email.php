<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__.'/../config/database.php';

$email = trim((string)(getenv('FINMANAGER_ADMIN_EMAIL') ?: ''));
if ($email === '' || strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Set FINMANAGER_ADMIN_EMAIL to a valid email address, then rerun.\n");
    exit(1);
}

try {
    $pdo = db();
    $query = $pdo->prepare("SELECT id FROM users WHERE username='admin' AND role='Admin' LIMIT 1");
    $query->execute();
    $adminId = $query->fetchColumn();
    if ($adminId === false) {
        fwrite(STDERR, "Administrator account not found. Initialize it before setting its recovery email.\n");
        exit(1);
    }

    $pdo->beginTransaction();
    $pdo->prepare('UPDATE users SET email=? WHERE id=?')->execute([strtolower($email), (int)$adminId]);
    $pdo->prepare(
        "INSERT INTO audit_logs(user_id,action,module,record_id,description) VALUES(?,'recovery_email_update','auth',?,'Administrator recovery email updated from CLI')"
    )->execute([(int)$adminId, (int)$adminId]);
    $pdo->commit();
    fwrite(STDOUT, "Administrator recovery email updated. Confirm SMTP delivery by requesting a reset.\n");
} catch (Throwable $error) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Could not update administrator recovery email. Confirm database configuration and address uniqueness.\n");
    exit(1);
}
