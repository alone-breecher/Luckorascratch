<?php
/**
 * GET /admin/api/list.php?type=deposits|withdrawals|transfers|commissions|config
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');
require_admin('support');

$type = $_GET['type'] ?? '';
$pdo  = db();

switch ($type) {

    case 'deposits':
        $st = $pdo->query(
            'SELECT d.*, u.username, u.phone
             FROM deposits d JOIN users u ON u.id = d.user_id
             ORDER BY d.id DESC LIMIT 100'
        );
        echo json_encode(['ok' => true, 'rows' => $st->fetchAll()]);
        break;

    case 'withdrawals':
        $st = $pdo->query(
            'SELECT w.*, u.username, u.phone
             FROM withdrawals w JOIN users u ON u.id = w.user_id
             ORDER BY w.id DESC LIMIT 100'
        );
        echo json_encode(['ok' => true, 'rows' => $st->fetchAll()]);
        break;

    case 'transfers':
        $st = $pdo->query(
            'SELECT t.id, t.amount, t.fee, t.created_at,
                    s.username AS sender, r.username AS receiver
             FROM transfers t
             JOIN users s ON s.id = t.sender_id
             JOIN users r ON r.id = t.receiver_id
             ORDER BY t.id DESC LIMIT 200'
        );
        echo json_encode(['ok' => true, 'rows' => $st->fetchAll()]);
        break;

    case 'commissions':
        $st = $pdo->query(
            'SELECT c.id, c.source_type, c.rate, c.amount, c.created_at,
                    a.username AS agent, u.username AS from_user
             FROM commissions c
             JOIN users a ON a.id = c.agent_id
             JOIN users u ON u.id = c.from_user_id
             ORDER BY c.id DESC LIMIT 200'
        );
        echo json_encode(['ok' => true, 'rows' => $st->fetchAll()]);
        break;

    case 'config':
        $st = $pdo->query('SELECT cfg_key, cfg_value, description FROM config ORDER BY cfg_key');
        echo json_encode(['ok' => true, 'rows' => $st->fetchAll()]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => 'Unknown type']);
}
