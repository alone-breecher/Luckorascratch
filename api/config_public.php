<?php
/**
 * GET /api/config_public.php
 * Returns only safe, non-sensitive config values needed by the frontend.
 */

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

// Only these keys are exposed publicly
$expose = [
    'transfer_fee_pct',
    'withdrawal_fee_pct',
    'min_deposit',
    'max_deposit',
    'min_withdrawal',
    'max_withdrawal',
    'min_transfer',
    'max_transfer',
    'site_name',
];

$out = ['ok' => true];
foreach ($expose as $key) {
    $out[$key] = cfg($key);
}

echo json_encode($out);
