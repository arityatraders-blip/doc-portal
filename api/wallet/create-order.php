<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$user  = requireAuth();
$body  = getJson();
$amount = (int) ($body['amount'] ?? 0); // ₹ rupees

if ($amount < 100) {
    jsonError('Minimum recharge amount is ₹100');
}
if ($amount > 100000) {
    jsonError('Maximum recharge amount is ₹1,00,000');
}

$amountPaise = $amount * 100;

// ── Call Razorpay API ─────────────────────────────────────────
$keyId     = env('RZP_KEY_ID');
$keySecret = env('RZP_KEY_SECRET');

$payload = json_encode([
    'amount'   => $amountPaise,
    'currency' => 'INR',
    'receipt'  => 'rcpt_' . uniqid(),
    'notes'    => ['user_id' => $user['id']],
]);

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_USERPWD        => "{$keyId}:{$keySecret}",
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_TIMEOUT        => 15,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    error_log("Razorpay order create failed: {$response}");
    jsonError('Payment gateway error. Try again.', 502);
}

$order = json_decode($response, true);

// ── Store order in DB ─────────────────────────────────────────
DB::run(
    "INSERT INTO razorpay_orders (user_id, order_id, amount, currency, status)
     VALUES (?, ?, ?, 'INR', 'created')",
    [$user['id'], $order['id'], $amountPaise]
);

jsonOk([
    'order_id' => $order['id'],
    'amount'   => $amountPaise,
    'key_id'   => $keyId,
    'name'     => $user['name'] ?? $user['email'],
    'email'    => $user['email'],
]);
