<?php
/**
 * Razorpay Webhook Handler
 * ─────────────────────────
 * This is the ONLY place wallet is credited after payment.
 * Using DB transaction + idempotency guard prevents double-credit.
 *
 * Configure in Razorpay Dashboard:
 *   URL: https://yourdomain.com/webhook.php
 *   Secret: value of RZP_WEBHOOK_SECRET in .env
 *   Events: payment.captured
 */
declare(strict_types=1);

require_once __DIR__ . '/config/env.php';
require_once __DIR__ . '/config/database.php';

// ── 1. Read raw body BEFORE any parsing ──────────────────────
$rawBody = file_get_contents('php://input');

// ── 2. Verify webhook signature ──────────────────────────────
$webhookSecret   = env('RZP_WEBHOOK_SECRET');
$receivedSig     = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
$expectedSig     = hash_hmac('sha256', $rawBody, $webhookSecret);

if (!hash_equals($expectedSig, $receivedSig)) {
    http_response_code(403);
    exit('Signature mismatch');
}

// ── 3. Parse event ────────────────────────────────────────────
$event = json_decode($rawBody, true);
$eventName = $event['event'] ?? '';

if ($eventName !== 'payment.captured') {
    http_response_code(200);
    exit('Event ignored');
}

$payment = $event['payload']['payment']['entity'] ?? [];
$orderId = $payment['order_id']  ?? '';
$payId   = $payment['id']        ?? '';
$amount  = (int) ($payment['amount'] ?? 0); // paise

if (!$orderId || !$payId || $amount <= 0) {
    http_response_code(400);
    exit('Bad payload');
}

// ── 4. Credit wallet (atomic, idempotency-safe) ───────────────
try {
    $pdo = DB::get();
    $pdo->beginTransaction();

    // Lock order row & check idempotency
    $order = DB::run(
        "SELECT * FROM razorpay_orders WHERE order_id = ? FOR UPDATE",
        [$orderId]
    )->fetch();

    if (!$order) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Order not found');
    }

    if ($order['wallet_credited'] === 1) {
        // Already processed — idempotent success
        $pdo->commit();
        http_response_code(200);
        exit('Already credited');
    }

    $userId      = $order['user_id'];
    $amountRupee = $amount / 100;

    // Credit wallet
    DB::run(
        "UPDATE users SET wallet = wallet + ? WHERE id = ?",
        [$amountRupee, $userId]
    );

    // Fetch new balance
    $newBalance = (float) DB::run(
        "SELECT wallet FROM users WHERE id = ?",
        [$userId]
    )->fetchColumn();

    // Record transaction
    DB::run(
        "INSERT INTO wallet_transactions
           (user_id, type, amount, balance_after, description, reference_id)
         VALUES (?, 'credit', ?, ?, ?, ?)",
        [$userId, $amountRupee, $newBalance, "Wallet recharge via Razorpay", $orderId]
    );

    // Mark order as credited
    DB::run(
        "UPDATE razorpay_orders
         SET wallet_credited = 1, payment_id = ?, status = 'paid'
         WHERE id = ?",
        [$payId, $order['id']]
    );

    $pdo->commit();
    http_response_code(200);
    exit('OK');

} catch (\Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Webhook error: " . $e->getMessage());
    http_response_code(500);
    exit('Internal error');
}
