<?php
/**
 * GET /admin/api/scratch_list.php?page=1&per_page=50&result=all
 * Admin view of all scratch game records.
 * Requires finance role or higher.
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');

require_admin('finance');

$pdo     = db();
$perPage = min((int)($_GET['per_page'] ?? 50), 200);
$page    = max((int)($_GET['page'] ?? 1), 1);
$offset  = ($page - 1) * $perPage;
$result  = $_GET['result'] ?? 'all';

$allowed = ['lose', 'small_win', 'medium_win', 'jackpot'];
$where   = '1=1';
$params  = [];

if ($result !== 'all' && in_array($result, $allowed, true)) {
    $where    = 'sg.result = ?';
    $params[] = $result;
}

// Total count
$ct = $pdo->prepare("SELECT COUNT(*) FROM scratch_games sg WHERE $where");
$ct->execute($params);
$total = (int)$ct->fetchColumn();

// Rows
$params[] = $perPage;
$params[] = $offset;
$st = $pdo->prepare(
    "SELECT sg.id, sg.bet_amount, sg.win_amount, sg.result, sg.created_at,
            u.username, u.phone
     FROM scratch_games sg
     JOIN users u ON u.id = sg.user_id
     WHERE $where
     ORDER BY sg.id DESC
     LIMIT ? OFFSET ?"
);
$st->execute($params);

// Platform summary stats
$summary = $pdo->query(
    "SELECT
        COUNT(*)                          AS total_plays,
        COALESCE(SUM(bet_amount), 0)      AS total_revenue,
        COALESCE(SUM(win_amount), 0)      AS total_paid_out,
        COALESCE(SUM(bet_amount) - SUM(win_amount), 0) AS net_profit,
        SUM(result = 'jackpot')           AS jackpots,
        SUM(result != 'lose')             AS total_wins
     FROM scratch_games"
)->fetch();

echo json_encode([
    'ok'         => true,
    'rows'       => $st->fetchAll(),
    'summary'    => $summary,
    'total'      => $total,
    'page'       => $page,
    'total_pages'=> (int)ceil($total / $perPage) ?: 1,
]);
