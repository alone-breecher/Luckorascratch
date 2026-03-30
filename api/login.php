<?php
/**
 * POST /api/login.php
 * Body (JSON): { "phone": "...", "password": "..." }
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$body = json_decode(file_get_contents('php://input'), true);
$result = user_login($body['phone'] ?? '', $body['password'] ?? '');

http_response_code($result['ok'] ? 200 : 401);
echo json_encode($result);
