<?php
/**
 * POST /admin/api/config.php
 * Save one or more config key-value pairs.
 * Body (JSON): { "updates": { "transfer_fee_pct": "2.5", "withdrawal_fee_pct": "1" } }
 * Requires superadmin role.
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

require_admin('superadmin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'msg' => 'Method not allowed']);
    exit;
}

$body    = json_decode(file_get_contents('php://input'), true);
$updates = $body['updates'] ?? [];

if (!is_array($updates) || empty($updates)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'No updates provided']);
    exit;
}

// Whitelist of editable keys
$allowed = [
    // Wallet platform
    'transfer_fee_pct', 'withdrawal_fee_pct',
    'min_deposit', 'max_deposit',
    'min_withdrawal', 'max_withdrawal',
    'min_transfer', 'max_transfer',
    'referral_reg_bonus', 'referral_deposit_bonus',
    'agent_l1_deposit_pct', 'agent_l2_deposit_pct',
    'agent_l1_withdraw_pct', 'agent_l2_withdraw_pct',
    'agent_l1_transfer_pct', 'agent_l2_transfer_pct',
    'site_name', 'maintenance_mode',
    // Scratch card module
    'scratch_enabled', 'scratch_cost', 'scratch_daily_limit',
    'scratch_lose_pct', 'scratch_small_win_pct',
    'scratch_medium_win_pct', 'scratch_jackpot_pct',
    'scratch_small_win_min', 'scratch_small_win_max',
    'scratch_medium_win_min', 'scratch_medium_win_max',
    'scratch_jackpot_min', 'scratch_jackpot_max',
];

$pdo = db();
$saved = [];
$errors = [];

foreach ($updates as $key => $value) {
    if (!in_array($key, $allowed, true)) {
        $errors[] = "Unknown key: $key";
        continue;
    }
    $value = trim((string)$value);

    // Numeric validation for % and amount fields
    if (str_ends_with($key, '_pct') || in_array($key, ['min_deposit','max_deposit',
        'min_withdrawal','max_withdrawal','min_transfer','max_transfer',
        'referral_reg_bonus','referral_deposit_bonus'])) {
        if (!is_numeric($value) || (float)$value < 0) {
            $errors[] = "$key must be a non-negative number";
            continue;
        }
    }

    $pdo->prepare(
        'UPDATE config SET cfg_value=? WHERE cfg_key=?'
    )->execute([$value, $key]);

    $saved[] = $key;
}

echo json_encode(['ok' => true, 'saved' => $saved, 'errors' => $errors]);
