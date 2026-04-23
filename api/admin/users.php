<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/admin-auth.php';

setCorsHeaders();
requireAdmin();

$search = sanitize($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 25;
$offset = ($page - 1) * $limit;

if ($search) {
    $like = "%{$search}%";
    $rows = DB::run(
        "SELECT id,email,name,wallet,status,role,created_at
         FROM users WHERE email LIKE ? OR name LIKE ?
         ORDER BY created_at DESC LIMIT ? OFFSET ?",
        [$like, $like, $limit, $offset]
    )->fetchAll();
    $total = (int) DB::run(
        "SELECT COUNT(*) FROM users WHERE email LIKE ? OR name LIKE ?",
        [$like, $like]
    )->fetchColumn();
} else {
    $rows = DB::run(
        "SELECT id,email,name,wallet,status,role,created_at
         FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?",
        [$limit, $offset]
    )->fetchAll();
    $total = (int) DB::run("SELECT COUNT(*) FROM users")->fetchColumn();
}

jsonOk(['users' => $rows, 'total' => $total, 'page' => $page]);
