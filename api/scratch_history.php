<?php
/**
 * GET /api/scratch_history.php?page=1&per_page=20
 * Returns the logged-in user's scratch card history (paginated).
 */

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$user = auth_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Unauthorized']);
    exit;
}

$pdo     = db();
$perPage = min((int)($_GET['per_page'] ?? 20), 50);
$page    = max((int)($_GET['page']     ?? 1),  1);
$offset  = ($page - 1) * $perPage;

$total = (int)$pdo->prepare('SELECT COUNT(*) FROM scratch_games WHERE user_id = ?')
    ->execute([(int)$user['id']]) ? $pdo->query('SELECT FOUND_ROWS()')->fetchColumn() : 0;

// Recount properly
$ct = $pdo->prepare('SELECT COUNT(*) FROM scratch_games WHERE user_id = ?');
$ct->execute([(int)$user['id']]);
$total = (int)$ct->fetchColumn();

$st = $pdo->prepare(
    'SELECT id, bet_amount, win_amount, result, created_at
     FROM scratch_games
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT ? OFFSET ?'
);
$st->execute([(int)$user['id'], $perPage, $offset]);

// Summary stats
$stats = $pdo->prepare(
    'SELECT
        COUNT(*)                          AS total_plays,
        COALESCE(SUM(bet_amount), 0)      AS total_spent,
        COALESCE(SUM(win_amount), 0)      AS total_won,
        SUM(result != "lose")             AS total_wins,
        SUM(result = "jackpot")           AS jackpots
     FROM scratch_games WHERE user_id = ?'
);
$stats->execute([(int)$user['id']]);

echo json_encode([
    'ok'         => true,
    'rows'       => $st->fetchAll(),
    'stats'      => $stats->fetch(),
    'total'      => $total,
    'page'       => $page,
    'total_pages'=> (int)ceil($total / $perPage) ?: 1,
    'cost'       => (float)cfg('scratch_cost', '10'),
    'enabled'    => cfg('scratch_enabled', '1') === '1',
]);
