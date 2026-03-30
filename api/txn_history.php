<?php
/**
 * GET /api/txn_history.php?type=deposit,withdrawal,…&page=1&per_page=30
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$user = auth_user();
if (!$user) { http_response_code(401); echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); exit; }

$pdo     = db();
$perPage = min((int)($_GET['per_page'] ?? 30), 100);
$page    = max((int)($_GET['page'] ?? 1), 1);
$offset  = ($page - 1) * $perPage;

// Build type filter
$typeRaw = trim($_GET['type'] ?? '');
$allowed = ['deposit','withdrawal','transfer_in','transfer_out',
            'commission','referral_bonus','admin_credit','admin_debit'];
$types = [];
if ($typeRaw !== '') {
    foreach (explode(',', $typeRaw) as $t) {
        $t = trim($t);
        if (in_array($t, $allowed, true)) $types[] = $t;
    }
}

$whereUser = 'user_id = ' . (int)$user['id'];
$whereType = '';
$params    = [];

if ($types) {
    $ph = implode(',', array_fill(0, count($types), '?'));
    $whereType = " AND type IN ($ph)";
    $params    = $types;
}

// Count
$countSt = $pdo->prepare("SELECT COUNT(*) FROM wallet_transactions WHERE $whereUser $whereType");
$countSt->execute($params);
$total     = (int)$countSt->fetchColumn();
$totalPages = (int)ceil($total / $perPage) ?: 1;

// Rows
$params[] = $perPage;
$params[] = $offset;
$st = $pdo->prepare(
    "SELECT id, type, amount, fee, balance_after, note, created_at
     FROM wallet_transactions
     WHERE $whereUser $whereType
     ORDER BY id DESC
     LIMIT ? OFFSET ?"
);
$st->execute($params);

echo json_encode([
    'ok'          => true,
    'rows'        => $st->fetchAll(),
    'total'       => $total,
    'page'        => $page,
    'total_pages' => $totalPages,
]);
