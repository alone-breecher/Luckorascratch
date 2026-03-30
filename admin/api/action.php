<?php
/**
 * POST /admin/api/action.php
 * Handles deposit/withdrawal approve or reject.
 * Body (JSON): { "type": "deposit|withdrawal", "id": 5, "action": "approve|reject", "note": "..." }
 */

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/wallet.php';

header('Content-Type: application/json');

$admin = require_admin('finance');  // finance role or higher

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$type   = $body['type']   ?? '';
$id     = (int)($body['id'] ?? 0);
$action = $body['action'] ?? '';
$note   = trim($body['note'] ?? '');

if (!in_array($type, ['deposit', 'withdrawal'], true) ||
    !in_array($action, ['approve', 'reject'], true) ||
    $id <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Invalid input']);
    exit;
}

$pdo = db();

if ($type === 'deposit') {
    if ($action === 'approve') {
        $result = approve_deposit($id, (int)$admin['id']);
    } else {
        // Reject — just mark it, no balance was touched yet
        $st = $pdo->prepare(
            'UPDATE deposits SET status="rejected", admin_note=?, actioned_at=NOW(), actioned_by=?
             WHERE id=? AND status="pending"'
        );
        $st->execute([$note, (int)$admin['id'], $id]);
        $result = $st->rowCount() ? ['ok' => true] : ['ok' => false, 'msg' => 'Not found or already processed'];
    }
} else {
    if ($action === 'approve') {
        $result = approve_withdrawal($id, (int)$admin['id']);
    } else {
        // Reject — refund the balance that was already deducted on request
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT * FROM withdrawals WHERE id=? AND status="pending"');
            $st->execute([$id]);
            $wd = $st->fetch();
            if (!$wd) throw new RuntimeException('Not found or already processed');

            // Refund
            wallet_credit((int)$wd['user_id'], (float)$wd['amount'], 'admin_credit', 0, $id,
                "Withdrawal #{$id} rejected — refund");

            $pdo->prepare(
                'UPDATE withdrawals SET status="rejected", admin_note=?, actioned_at=NOW(), actioned_by=?
                 WHERE id=?'
            )->execute([$note, (int)$admin['id'], $id]);

            $pdo->commit();
            $result = ['ok' => true];
        } catch (Throwable $e) {
            $pdo->rollBack();
            $result = ['ok' => false, 'msg' => $e->getMessage()];
        }
    }
}

http_response_code($result['ok'] ? 200 : 400);
echo json_encode($result);
