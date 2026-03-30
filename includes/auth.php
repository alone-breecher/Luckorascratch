<?php
/**
 * Auth helpers — session-based for both users and admins.
 */

require_once __DIR__ . '/db.php';

function session_start_safe(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

// ── User Auth ───────────────────────────────────────────

function user_login(string $phone, string $password): array {
    $st = db()->prepare('SELECT * FROM users WHERE phone = ? AND is_active = 1');
    $st->execute([trim($phone)]);
    $user = $st->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'msg' => 'Invalid phone or password'];
    }
    session_start_safe();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['username'];
    return ['ok' => true];
}

function user_logout(): void {
    session_start_safe();
    session_unset();
    session_destroy();
}

function auth_user(): ?array {
    session_start_safe();
    if (empty($_SESSION['user_id'])) return null;
    $st = db()->prepare('SELECT * FROM users WHERE id = ? AND is_active = 1');
    $st->execute([$_SESSION['user_id']]);
    return $st->fetch() ?: null;
}

function require_user(): array {
    $u = auth_user();
    if (!$u) {
        header('Location: /login.php');
        exit;
    }
    return $u;
}

// ── Admin Auth ──────────────────────────────────────────

function admin_login(string $username, string $password): array {
    $st = db()->prepare('SELECT * FROM admins WHERE username = ? AND is_active = 1');
    $st->execute([trim($username)]);
    $admin = $st->fetch();
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return ['ok' => false, 'msg' => 'Invalid credentials'];
    }
    session_start_safe();
    session_regenerate_id(true);
    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_role'] = $admin['role'];
    return ['ok' => true, 'role' => $admin['role']];
}

function auth_admin(): ?array {
    session_start_safe();
    if (empty($_SESSION['admin_id'])) return null;
    $st = db()->prepare('SELECT * FROM admins WHERE id = ? AND is_active = 1');
    $st->execute([$_SESSION['admin_id']]);
    return $st->fetch() ?: null;
}

function require_admin(string $minRole = 'support'): array {
    $a = auth_admin();
    if (!$a) {
        header('Location: /admin/login.php');
        exit;
    }
    $hierarchy = ['support' => 1, 'finance' => 2, 'superadmin' => 3];
    if (($hierarchy[$a['role']] ?? 0) < ($hierarchy[$minRole] ?? 99)) {
        http_response_code(403);
        die('Access denied.');
    }
    return $a;
}
