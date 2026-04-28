<?php

declare(strict_types=1);

session_start();

function env_load(string $path): array
{
    $vars = [];
    if (! file_exists($path)) {
        return $vars;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $vars[trim($k)] = trim($v, " \t\n\r\0\x0B\"");
    }
    return $vars;
}

$GLOBALS['env'] = env_load(__DIR__.'/../.env');

function env(string $key, ?string $default = null): ?string
{
    return $GLOBALS['env'][$key] ?? $default;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbFile = __DIR__.'/../database/database.sqlite';
    if (! file_exists($dbFile)) {
        touch($dbFile);
    }

    $pdo = new PDO('sqlite:'.$dbFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $pdo;
}

function auth_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT u.*, r.name as role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_login(): array
{
    $user = auth_user();
    if (! $user) {
        header('Location: /login');
        exit;
    }
    return $user;
}

function require_role(array $allowed): array
{
    $user = require_login();
    if (! in_array($user['role_name'], $allowed, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
    return $user;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function flash(?string $msg = null): ?string
{
    if ($msg !== null) {
        $_SESSION['flash'] = $msg;
        return null;
    }
    $val = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $val;
}

function redirect(string $path): never
{
    header('Location: '.$path);
    exit;
}
