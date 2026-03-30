<?php
/**
 * POST /admin/api/users.php
 * Actions: search | set_agent_level | manual_credit | manual_debit | toggle_active
 * Body (JSON): { "action": "...", ...params }
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/wallet.php';

header('Content-Type: application/json');

$admin = require_admin('support');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$action = $body['action'] ?? '';
$pdo    = db();

// ── search ──────────────────────────────────────────────────────────────────
if ($action === 'search') {
    $q = '%' . trim($body['q'] ?? '') . '%';
    $st = $pdo->prepare(
        'SELECT id, username, phone, balance, agent_level, is_active, referral_code, created_at
         FROM users
         WHERE username LIKE ? OR phone LIKE ?
         ORDER BY id DESC LIMIT 50'
    );
    $st->execute([$q, $q]);
    echo json_encode(['ok' => true, 'users' => $st->fetchAll()]);
    exit;
}

// ── set_agent_level ─────────────────────────────────────────────────────────
if ($action === 'set_agent_level') {
    require_admin('superadmin');
    $userId = (int)($body['user_id'] ?? 0);
    $level  = (int)($body['level']   ?? 0);
    if ($userId <= 0 || !in_array($level, [0, 1, 2], true)) {
        echo json_encode(['ok' => false, 'msg' => 'Invalid input']); exit;
    }
    $pdo->prepare('UPDATE users SET agent_level=? WHERE id=?')->execute([$level, $userId]);
    echo json_encode(['ok' => true]);
    exit;
}

// ── manual_credit ────────────────────────────────────────────────────────────
if ($action === 'manual_credit') {
    require_admin('finance');
    $userId = (int)($body['user_id'] ?? 0);
    $amount = filter_var($body['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
    $note   = trim($body['note'] ?? 'Admin credit');
    if ($userId <= 0 || $amount === false || $amount <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'Invalid input']); exit;
    }
    try {
        $pdo->beginTransaction();
        wallet_credit($userId, $amount, 'admin_credit', 0, null, $note);
        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

// ── manual_debit ─────────────────────────────────────────────────────────────
if ($action === 'manual_debit') {
    require_admin('finance');
    $userId = (int)($body['user_id'] ?? 0);
    $amount = filter_var($body['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
    $note   = trim($body['note'] ?? 'Admin debit');
    if ($userId <= 0 || $amount === false || $amount <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'Invalid input']); exit;
    }
    try {
        $pdo->beginTransaction();
        wallet_debit($userId, $amount, 'admin_debit', 0, null, $note);
        $pdo->commit();
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        $pdo->rollBack();
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}

// ── toggle_active ────────────────────────────────────────────────────────────
if ($action === 'toggle_active') {
    require_admin('superadmin');
    $userId = (int)($body['user_id'] ?? 0);
    if ($userId <= 0) { echo json_encode(['ok' => false, 'msg' => 'Invalid user_id']); exit; }
    $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=?')->execute([$userId]);
    echo json_encode(['ok' => true]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'msg' => 'Unknown action']);
