<?php
declare(strict_types=1);

function load_smtp_environment(): void
{
    $path = dirname(__DIR__).DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.'.env';
    if (!is_file($path)) {
        return;
    }
    if (!is_readable($path)) {
        throw new RuntimeException('SMTP environment file is not readable.');
    }

    $allowed = [
        'FINMANAGER_SMTP_HOST',
        'FINMANAGER_SMTP_PORT',
        'FINMANAGER_SMTP_USERNAME',
        'FINMANAGER_SMTP_PASSWORD',
        'FINMANAGER_SMTP_ENCRYPTION',
        'FINMANAGER_MAIL_FROM',
        'FINMANAGER_MAIL_FROM_NAME',
        'FINMANAGER_APP_URL',
    ];
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('SMTP environment file could not be read.');
    }

    $seen = [];
    foreach ($lines as $index => $line) {
        if ($index === 0) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line) ?? $line;
        }
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=\s*(.*)$/', $line, $matches)) {
            throw new RuntimeException('Invalid SMTP environment entry on line '.($index + 1).'.');
        }

        $name = $matches[1];
        if (!in_array($name, $allowed, true) || isset($seen[$name])) {
            throw new RuntimeException('Unknown or duplicate SMTP environment key on line '.($index + 1).'.');
        }
        $seen[$name] = true;
        $value = trim($matches[2]);
        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            if (strlen($value) < 2 || substr($value, -1) !== $quote) {
                throw new RuntimeException('Unclosed quote in SMTP environment entry on line '.($index + 1).'.');
            }
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false) {
            putenv($name.'='.$value);
        }
    }
}

function send_password_reset_email(string $recipient, string $token): void
{
    load_smtp_environment();

    $host = getenv('FINMANAGER_SMTP_HOST') ?: '';
    $port = filter_var(getenv('FINMANAGER_SMTP_PORT') ?: '', FILTER_VALIDATE_INT);
    $username = getenv('FINMANAGER_SMTP_USERNAME') ?: '';
    $password = getenv('FINMANAGER_SMTP_PASSWORD') ?: '';
    $encryption = strtolower(getenv('FINMANAGER_SMTP_ENCRYPTION') ?: '');
    $fromEmail = getenv('FINMANAGER_MAIL_FROM') ?: '';
    $fromName = getenv('FINMANAGER_MAIL_FROM_NAME') ?: 'FinManager';
    $baseUrl = rtrim(getenv('FINMANAGER_APP_URL') ?: '', '/');

    if ($host === '' || $port === false || $port < 1 || $port > 65535
        || $username === '' || $password === ''
        || !in_array($encryption, ['tls', 'ssl'], true)
        || filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false
        || $baseUrl === '') {
        throw new RuntimeException('SMTP configuration is incomplete or invalid.');
    }

    $url = parse_url($baseUrl);
    if (!is_array($url) || !in_array($url['scheme'] ?? '', ['http', 'https'], true)
        || empty($url['host']) || isset($url['user']) || isset($url['pass'])
        || isset($url['query']) || isset($url['fragment'])) {
        throw new RuntimeException('FINMANAGER_APP_URL must be an absolute HTTP(S) URL without credentials, query, or fragment.');
    }
    if (($url['scheme'] ?? '') !== 'https'
        && !in_array(strtolower((string)$url['host']), ['localhost', '127.0.0.1', '[::1]'], true)) {
        throw new RuntimeException('Password reset links require HTTPS outside localhost.');
    }

    $autoload = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'backend'.DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('PHPMailer is not installed. Run composer install in the project root.');
    }
    require_once $autoload;

    $mailerClass = \PHPMailer\PHPMailer\PHPMailer::class;
    if (!class_exists($mailerClass)) {
        throw new RuntimeException('PHPMailer could not be loaded from Composer dependencies.');
    }

    $mailer = new $mailerClass(true);
    $mailer->isSMTP();
    $mailer->Host = $host;
    $mailer->SMTPAuth = true;
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->SMTPSecure = $encryption === 'ssl'
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = $port;
    $mailer->Timeout = 10;
    $mailer->CharSet = 'UTF-8';
    $mailer->setFrom($fromEmail, $fromName);
    $mailer->addAddress($recipient);
    $mailer->isHTML(false);
    $mailer->Subject = 'Reset your FinManager password';
    $resetUrl = $baseUrl.'/frontend/pages/reset-password.html#token='.rawurlencode($token);
    $mailer->Body = "A password reset was requested for your FinManager account.\n\n"
        ."Use this link within 30 minutes to choose a new password:\n{$resetUrl}\n\n"
        ."If you did not request this, you can ignore this email.";
    $mailer->send();
}
