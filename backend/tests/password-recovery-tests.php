<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

try {
    $pdo = test_prepare_database();
    test_start_server($pdo);

    $username = test_unique('recovery-user');
    $email = str_replace('-', '.', $username).'@example.test';
    $oldPassword = bin2hex(random_bytes(16));
    $insert = $pdo->prepare(
        "INSERT INTO users(full_name,username,email,password,role,status) VALUES(?,?,?,?,'Staff','Active')"
    );
    $insert->execute([
        'Password Recovery Test User',
        $username,
        $email,
        password_hash($oldPassword, PASSWORD_DEFAULT),
    ]);
    $userId = (int)$pdo->lastInsertId();

    [$invalidEmailStatus] = test_api('POST', 'auth/password-reset-request.php', ['email' => 'not-an-email'], false);
    test_status([$invalidEmailStatus, []], 422, 'password reset request validates email syntax');
    [$invalidAccountEmailStatus] = test_api('POST', 'users/create.php', [
        'full_name' => 'Invalid Email Recovery Test',
        'username' => test_unique('invalid-email'),
        'email' => 'not-an-email',
        'password' => bin2hex(random_bytes(16)),
        'role' => 'Staff',
    ]);
    test_status([$invalidAccountEmailStatus, []], 422, 'user management rejects invalid recovery email addresses');

    [$knownStatus, $knownResponse] = test_api('POST', 'auth/password-reset-request.php', ['email' => $email], false);
    [$unknownStatus, $unknownResponse] = test_api('POST', 'auth/password-reset-request.php', [
        'email' => test_unique('missing').'@example.test',
    ], false);
    test_assert(
        $knownStatus === 200 && $unknownStatus === 200
        && ($knownResponse['message'] ?? '') === ($unknownResponse['message'] ?? ''),
        'known and unknown email addresses receive the same recovery response'
    );
    test_assert(
        !str_contains(json_encode($knownResponse, JSON_THROW_ON_ERROR), $email),
        'password reset response does not disclose the requested email'
    );

    for ($attempt = 0; $attempt < 3; $attempt++) {
        test_api('POST', 'auth/password-reset-request.php', ['email' => $email], false);
    }
    $requestCount = $pdo->prepare('SELECT COUNT(*) FROM password_reset_requests WHERE user_id=?');
    $requestCount->execute([$userId]);
    $tokenCount = $pdo->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE user_id=?');
    $tokenCount->execute([$userId]);
    test_assert((int)$requestCount->fetchColumn() === 4, 'recovery attempts are counted for throttling');
    test_assert((int)$tokenCount->fetchColumn() === 3, 'per-account limit caps reset email sends');

    for ($attempt = 0; $attempt < 5; $attempt++) {
        test_api('POST', 'auth/password-reset-request.php', [
            'email' => test_unique('unknown').'@example.test',
        ], false);
    }
    $ipRequestCount = $pdo->prepare(
        'SELECT COUNT(*) FROM password_reset_requests WHERE ip_hash=?'
    );
    $ipHash = hash('sha256', '127.0.0.1');
    $ipRequestCount->execute([$ipHash]);
    test_assert((int)$ipRequestCount->fetchColumn() === 10, 'request IP reaches the configured rate limit');

    $limitedUsername = test_unique('ip-limited-user');
    $limitedEmail = str_replace('-', '.', $limitedUsername).'@example.test';
    $insert->execute([
        'IP Limited Recovery User',
        $limitedUsername,
        $limitedEmail,
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    ]);
    test_api('POST', 'auth/password-reset-request.php', ['email' => $limitedEmail], false);
    $limitedUserId = (int)$pdo->lastInsertId();
    $limitedTokenCount = $pdo->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE user_id=?');
    $limitedTokenCount->execute([$limitedUserId]);
    test_assert((int)$limitedTokenCount->fetchColumn() === 0, 'IP rate limit prevents additional reset tokens');

    [$loginStatus] = test_api('POST', 'auth/login.php', [
        'username' => $username,
        'password' => $oldPassword,
    ], false);
    test_status([$loginStatus, []], 200, 'recovery test account can sign in before reset');

    $token = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO password_reset_tokens(user_id,token_hash,ip_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))'
    )->execute([$userId, hash('sha256', $token), hash('sha256', '127.0.0.1')]);
    $newPassword = bin2hex(random_bytes(16));
    [$resetStatus] = test_api('POST', 'auth/password-reset.php', [
        'token' => $token,
        'password' => $newPassword,
    ], false);
    test_status([$resetStatus, []], 200, 'valid reset token changes password');

    $verifyUser = $pdo->prepare('SELECT password,auth_version FROM users WHERE id=?');
    $verifyUser->execute([$userId]);
    $updatedUser = $verifyUser->fetch();
    test_assert(password_verify($newPassword, $updatedUser['password']), 'new password is stored as a password hash');
    test_assert((int)$updatedUser['auth_version'] === 1, 'password reset increments the session version');

    [$staleSessionStatus] = test_api('GET', 'auth/me.php');
    test_status([$staleSessionStatus, []], 401, 'password reset invalidates existing sessions');
    [$oldLoginStatus] = test_api('POST', 'auth/login.php', [
        'username' => $username,
        'password' => $oldPassword,
    ], false);
    test_status([$oldLoginStatus, []], 401, 'old password cannot authenticate after reset');
    [$newLoginStatus] = test_api('POST', 'auth/login.php', [
        'username' => $username,
        'password' => $newPassword,
    ], false);
    test_status([$newLoginStatus, []], 200, 'new password can authenticate after reset');

    [$replayStatus] = test_api('POST', 'auth/password-reset.php', [
        'token' => $token,
        'password' => bin2hex(random_bytes(16)),
    ], false);
    test_status([$replayStatus, []], 400, 'a successful reset token cannot be reused');

    $expiredToken = bin2hex(random_bytes(32));
    $pdo->prepare(
        'INSERT INTO password_reset_tokens(user_id,token_hash,ip_hash,expires_at) VALUES(?,?,?,DATE_SUB(NOW(),INTERVAL 1 MINUTE))'
    )->execute([$userId, hash('sha256', $expiredToken), hash('sha256', '127.0.0.1')]);
    [$expiredStatus] = test_api('POST', 'auth/password-reset.php', [
        'token' => $expiredToken,
        'password' => bin2hex(random_bytes(16)),
    ], false);
    test_status([$expiredStatus, []], 400, 'expired reset token is rejected');

    test_finish();
} catch (Throwable $error) {
    fwrite(STDERR, 'FAIL: '.$error->getMessage()."\n");
    exit(1);
} finally {
    test_stop_server();
}
