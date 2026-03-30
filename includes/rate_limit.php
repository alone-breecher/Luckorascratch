<?php
/**
 * Simple DB-backed rate limiter.
 * Call rate_limit('transfer', $userId, 10, 60) to allow max 10 calls per 60s per user.
 */

require_once __DIR__ . '/db.php';

function rate_limit(string $action, string $identity, int $maxHits, int $windowSeconds): void {
    $pdo = db();
    $key = $action . ':' . $identity;
    $now = time();
    $windowStart = $now - $windowSeconds;

    // Clean old entries
    $pdo->prepare('DELETE FROM rate_limits WHERE action_key = ? AND hit_time < ?')
        ->execute([$key, $windowStart]);

    // Count current window
    $st = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE action_key = ? AND hit_time >= ?');
    $st->execute([$key, $windowStart]);
    $count = (int)$st->fetchColumn();

    if ($count >= $maxHits) {
        http_response_code(429);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'msg' => 'Too many requests. Please wait and try again.']);
        exit;
    }

    // Record this hit
    $pdo->prepare('INSERT INTO rate_limits (action_key, hit_time) VALUES (?, ?)')
        ->execute([$key, $now]);
}
