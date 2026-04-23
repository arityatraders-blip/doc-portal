<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();
$user = requireAuth();

$page  = max(1, (int) ($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$rows = DB::run(
    "SELECT id, type, amount, balance_after, description, reference_id, created_at
     FROM wallet_transactions
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT ? OFFSET ?",
    [$user['id'], $limit, $offset]
)->fetchAll();

$total = (int) DB::run(
    "SELECT COUNT(*) FROM wallet_transactions WHERE user_id = ?",
    [$user['id']]
)->fetchColumn();

jsonOk([
    'transactions' => $rows,
    'total'        => $total,
    'page'         => $page,
    'pages'        => (int) ceil($total / $limit),
]);
