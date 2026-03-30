<?php
/**
 * GET /api/scratch_odds.php
 * Returns the current probability and reward range config.
 * Safe to expose publicly — no sensitive data, no outcome control.
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Must be logged in (prevents scraping by bots)
if (!auth_user()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

echo json_encode([
    'ok'          => true,
    'enabled'     => cfg('scratch_enabled', '1') === '1',
    'cost'        => (float)cfg('scratch_cost', '10'),
    'lose_pct'    => (float)cfg('scratch_lose_pct',       '60'),
    'small_pct'   => (float)cfg('scratch_small_win_pct',  '30'),
    'medium_pct'  => (float)cfg('scratch_medium_win_pct', '9'),
    'jackpot_pct' => (float)cfg('scratch_jackpot_pct',    '1'),
    'small_min'   => (float)cfg('scratch_small_win_min',  '15'),
    'small_max'   => (float)cfg('scratch_small_win_max',  '30'),
    'medium_min'  => (float)cfg('scratch_medium_win_min', '50'),
    'medium_max'  => (float)cfg('scratch_medium_win_max', '150'),
    'jackpot_min' => (float)cfg('scratch_jackpot_min',    '500'),
    'jackpot_max' => (float)cfg('scratch_jackpot_max',    '2000'),
    'daily_limit' => (int)cfg('scratch_daily_limit',      '10'),
]);
