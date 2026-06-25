<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return row('SELECT * FROM users WHERE id = ?', [(int) $_SESSION['user_id']]);
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        $prefix = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : '';
        header('Location: ' . $prefix . 'login.php');
        exit;
    }

    return $user;
}

function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('權限不足');
    }

    return $user;
}

function attempt_login(string $username, string $password): bool
{
    $user = row('SELECT * FROM users WHERE username = ? AND status = "active"', [$username]);
    if (!$user || !hash_equals($user['password_hash'], hash('sha256', $password))) {
        return false;
    }

    $_SESSION['user_id'] = (int) $user['id'];
    execute_sql('INSERT INTO audit_logs (actor_id, action, detail) VALUES (?, ?, ?)', [
        $user['id'],
        '登入',
        $user['username'] . ' 登入系統',
    ]);
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}
