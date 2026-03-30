<?php
/**
 * GET /api/lookup_user.php?phone=+91xxxxxxxxxx
 * Returns username only (no sensitive data) if user exists.
 * Used for transfer recipient verification.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json');

$user = auth_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

// 30 lookups per minute per user
rate_limit('lookup', (string)$user['id'], 30, 60);

$phone = trim($_GET['phone'] ?? '');
if (strlen($phone) < 7) {
    echo json_encode(['ok' => false, 'msg' => 'Invalid phone']);
    exit;
}

$st = db()->prepare(
    'SELECT username FROM users WHERE phone = ? AND is_active = 1 AND id != ?'
);
$st->execute([$phone, (int)$user['id']]);
$row = $st->fetch();

if ($row) {
    echo json_encode(['ok' => true, 'username' => $row['username']]);
} else {
    echo json_encode(['ok' => false, 'msg' => 'User not found']);
}
