<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/admin-auth.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$admin = requireAdmin();
$body  = getJson();

$userId = (int)($body['user_id'] ?? 0);
$action = sanitize($body['action'] ?? '');   // 'add' | 'subtract' | 'set'
$amount = (float)($body['amount']  ?? 0);
$note   = sanitize($body['note']   ?? 'Admin adjustment');

if (!$userId || !in_array($action, ['add','subtract','set'], true) || $amount < 0) {
    jsonError('Invalid parameters');
}

$pdo = DB::get();
$pdo->beginTransaction();

try {
    $user = DB::run("SELECT id, wallet FROM users WHERE id = ? FOR UPDATE", [$userId])->fetch();
    if (!$user) { $pdo->rollBack(); jsonError('User not found', 404); }

    $oldBalance = (float)$user['wallet'];

    $newBalance = match($action) {
        'add'      => $oldBalance + $amount,
        'subtract' => max(0, $oldBalance - $amount),
        'set'      => $amount,
    };

    $diff = $newBalance - $oldBalance;
    $type = $diff >= 0 ? 'credit' : 'debit';
    $absDiff = abs($diff);

    DB::run("UPDATE users SET wallet = ? WHERE id = ?", [$newBalance, $userId]);

    if ($absDiff > 0) {
        DB::run(
            "INSERT INTO wallet_transactions
               (user_id, type, amount, balance_after, description, reference_id)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $type, $absDiff, $newBalance, "Admin: {$note}", "admin_{$admin['uid']}"]
        );
    }

    $pdo->commit();
    jsonOk(['new_balance' => $newBalance, 'old_balance' => $oldBalance]);

} catch (\Throwable $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    jsonError('Server error', 500);
}
