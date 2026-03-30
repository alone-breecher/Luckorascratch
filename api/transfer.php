<?php
/**
 * POST /api/transfer.php
 * Body (JSON): { "receiver_phone": "...", "amount": 500, "note": "..." }
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/wallet.php';
require_once __DIR__ . '/../includes/rate_limit.php';

header('Content-Type: application/json');

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

// Must be logged in
$user = auth_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

// Max 20 transfers per user per hour
rate_limit('transfer', (string)$user['id'], 20, 3600);

$body = json_decode(file_get_contents('php://input'), true);

$receiverPhone = trim($body['receiver_phone'] ?? '');
$amount        = filter_var($body['amount'] ?? 0, FILTER_VALIDATE_FLOAT);

if (!$receiverPhone || $amount === false || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Invalid input']);
    exit;
}

$result = wallet_transfer((int)$user['id'], $receiverPhone, (float)$amount);

http_response_code($result['ok'] ? 200 : 400);
echo json_encode($result);
