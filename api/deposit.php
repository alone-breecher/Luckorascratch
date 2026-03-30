<?php
/**
 * POST /api/deposit.php
 * Body (JSON): { "amount": 500, "method": "UPI", "txn_reference": "TXN123", "proof_url": "..." }
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$user = auth_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

$body   = json_decode(file_get_contents('php://input'), true);
$amount = filter_var($body['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
$method = trim($body['method'] ?? '');
$txnRef = trim($body['txn_reference'] ?? '');
$proof  = trim($body['proof_url'] ?? '');

$minD = (float)cfg('min_deposit', '100');
$maxD = (float)cfg('max_deposit', '500000');

if ($amount === false || $amount < $minD) {
    echo json_encode(['ok' => false, 'msg' => "Minimum deposit is $minD"]);
    exit;
}
if ($amount > $maxD) {
    echo json_encode(['ok' => false, 'msg' => "Maximum deposit is $maxD"]);
    exit;
}
if (empty($method) || empty($txnRef)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Method and transaction reference required']);
    exit;
}

// Sanitise proof URL
$proofSafe = filter_var($proof, FILTER_VALIDATE_URL) ? $proof : null;

try {
    $pdo = db();
    $pdo->prepare(
        'INSERT INTO deposits (user_id, amount, method, txn_reference, proof_url)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([(int)$user['id'], $amount, $method, $txnRef, $proofSafe]);

    echo json_encode(['ok' => true, 'msg' => 'Deposit request submitted. Awaiting admin approval.']);
} catch (Throwable $e) {
    error_log('deposit_request: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Could not submit request.']);
}
