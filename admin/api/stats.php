<?php
/**
 * GET /admin/api/stats.php
 * Returns aggregate numbers for the dashboard.
 */

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json');
require_admin('support');

$pdo = db();

$stats = [];

$stats['total_users']        = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$stats['total_balance']      = (float)$pdo->query('SELECT COALESCE(SUM(balance),0) FROM users')->fetchColumn();
$stats['pending_deposits']   = (int)$pdo->query('SELECT COUNT(*) FROM deposits WHERE status="pending"')->fetchColumn();
$stats['pending_withdrawals']= (int)$pdo->query('SELECT COUNT(*) FROM withdrawals WHERE status="pending"')->fetchColumn();
$stats['today_transfers']    = (int)$pdo->query('SELECT COUNT(*) FROM transfers WHERE DATE(created_at)=CURDATE()')->fetchColumn();
$stats['total_commissions']  = (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM commissions')->fetchColumn();

$stats['ok'] = true;
echo json_encode($stats);
