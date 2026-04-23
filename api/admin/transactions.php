<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/admin-auth.php';

setCorsHeaders();
requireAdmin();

$page    = max(1, (int)($_GET['page']    ?? 1));
$userId  = (int)($_GET['user_id']        ?? 0);
$type    = sanitize($_GET['type']        ?? '');
$limit   = 30;
$offset  = ($page - 1) * $limit;

$where  = ['1=1'];
$params = [];

if ($userId) { $where[] = 'wt.user_id = ?'; $params[] = $userId; }
if (in_array($type, ['credit','debit'], true)) { $where[] = 'wt.type = ?'; $params[] = $type; }

$whereStr = implode(' AND ', $where);

$rows = DB::run(
    "SELECT wt.id, wt.user_id, u.email, wt.type, wt.amount,
            wt.balance_after, wt.description, wt.reference_id, wt.created_at
     FROM wallet_transactions wt
     JOIN users u ON u.id = wt.user_id
     WHERE {$whereStr}
     ORDER BY wt.created_at DESC
     LIMIT ? OFFSET ?",
    [...$params, $limit, $offset]
)->fetchAll();

$total = (int) DB::run(
    "SELECT COUNT(*) FROM wallet_transactions wt WHERE {$whereStr}",
    $params
)->fetchColumn();

// Summary stats
$stats = DB::run(
    "SELECT
       SUM(CASE WHEN type='credit' THEN amount ELSE 0 END) as total_credits,
       SUM(CASE WHEN type='debit'  THEN amount ELSE 0 END) as total_debits,
       COUNT(*) as total_count
     FROM wallet_transactions wt WHERE {$whereStr}",
    $params
)->fetch();

jsonOk([
    'transactions' => $rows,
    'total'        => $total,
    'page'         => $page,
    'pages'        => (int)ceil($total / $limit),
    'stats'        => $stats,
]);
