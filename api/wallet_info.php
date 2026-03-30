<?php
/**
 * GET /api/wallet_info.php
 * Returns balance + last 20 transactions for logged-in user.
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$user = auth_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

$pdo = db();

// Recent transactions
$st = $pdo->prepare(
    'SELECT type, amount, fee, balance_after, note, created_at
     FROM wallet_transactions
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 20'
);
$st->execute([(int)$user['id']]);
$txns = $st->fetchAll();

// Referral stats
$st2 = $pdo->prepare(
    'SELECT COUNT(*) AS total_referrals,
            COALESCE(SUM(amount),0) AS total_bonus
     FROM referral_bonuses WHERE referrer_id = ?'
);
$st2->execute([(int)$user['id']]);
$ref = $st2->fetch();

echo json_encode([
    'ok'              => true,
    'balance'         => (float)$user['balance'],
    'referral_code'   => $user['referral_code'],
    'agent_level'     => (int)$user['agent_level'],
    'total_referrals' => (int)$ref['total_referrals'],
    'total_ref_bonus' => (float)$ref['total_bonus'],
    'transactions'    => $txns,
]);
