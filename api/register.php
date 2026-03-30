<?php
/**
 * POST /api/register.php
 * Body (JSON): { "username": "john", "phone": "+911234567890", "password": "Secret@1", "referral_code": "ABC123" }
 */

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/register.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);

$result = register_user(
    $body['username']     ?? '',
    $body['phone']        ?? '',
    $body['password']     ?? '',
    $body['referral_code'] ?? ''
);

http_response_code($result['ok'] ? 201 : 400);
echo json_encode($result);
