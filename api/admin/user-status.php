<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/admin-auth.php';

setCorsHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);
requireAdmin();

$body   = getJson();
$userId = (int)($body['user_id'] ?? 0);
$status = sanitize($body['status'] ?? '');

if (!$userId || !in_array($status, ['active','blocked'], true)) {
    jsonError('Invalid parameters');
}

DB::run("UPDATE users SET status = ? WHERE id = ?", [$status, $userId]);
jsonOk(['message' => "User {$status}"]);
