<?php
/**
 * POST /api/withdraw.php
 * Body (JSON): { "amount": 500, "method": "UPI", "account_detail": "{...}" }
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/wallet.php';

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

$body          = json_decode(file_get_contents('php://input'), true);
$amount        = filter_var($body['amount'] ?? 0, FILTER_VALIDATE_FLOAT);
$method        = trim($body['method'] ?? '');
$accountDetail = trim($body['account_detail'] ?? '');

if ($amount === false || $amount <= 0 || empty($method) || empty($accountDetail)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Invalid input']);
    exit;
}

// Validate account_detail is valid JSON
$decoded = json_decode($accountDetail, true);
if (!is_array($decoded)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'account_detail must be a JSON object']);
    exit;
}

$result = request_withdrawal((int)$user['id'], (float)$amount, $method, $accountDetail);
http_response_code($result['ok'] ? 200 : 400);
echo json_encode($result);
