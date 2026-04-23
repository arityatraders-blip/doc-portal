<?php
/**
 * Called by frontend after Razorpay checkout success.
 * We verify the signature but do NOT credit wallet here — that is
 * the webhook's job. We just return a "pending" message so the UI
 * can show "Payment received, wallet will update shortly."
 *
 * This prevents double-credit if webhook fires before this endpoint.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$user = requireAuth();
$body = getJson();

$orderId   = sanitize($body['razorpay_order_id']  ?? '');
$paymentId = sanitize($body['razorpay_payment_id'] ?? '');
$signature = sanitize($body['razorpay_signature']  ?? '');

if (!$orderId || !$paymentId || !$signature) {
    jsonError('Missing payment parameters');
}

// ── Signature verification ────────────────────────────────────
$expectedSig = hash_hmac('sha256', "{$orderId}|{$paymentId}", env('RZP_KEY_SECRET'));
if (!hash_equals($expectedSig, $signature)) {
    jsonError('Signature mismatch — possible tamper attempt', 403);
}

// ── Check order belongs to this user ─────────────────────────
$order = DB::run(
    "SELECT * FROM razorpay_orders WHERE order_id = ? AND user_id = ?",
    [$orderId, $user['id']]
)->fetch();

if (!$order) {
    jsonError('Order not found', 404);
}

if ($order['status'] === 'paid') {
    jsonOk(['message' => 'Already processed']);
}

// Mark as paid with payment ID (webhook will credit wallet)
DB::run(
    "UPDATE razorpay_orders
     SET status = 'paid', payment_id = ?, razorpay_sig = ?
     WHERE id = ? AND status = 'created'",
    [$paymentId, $signature, $order['id']]
);

jsonOk(['message' => 'Payment verified. Wallet updating…']);
