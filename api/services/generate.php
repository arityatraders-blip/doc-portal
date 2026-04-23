<?php
/**
 * POST /api/services/generate.php
 *
 * Body: {
 *   service_slug: "pan",
 *   idempotency_key: "<uuid>",   // frontend must generate & store per-session
 *   input_data: { ... }          // form fields (NOT stored on first call check)
 * }
 *
 * Returns: { success, generation_id, balance }
 *
 * Security:
 *  - DB transaction + SELECT FOR UPDATE prevents race-condition double deduction
 *  - idempotency_key (unique constraint) prevents double submissions
 */
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$user = requireAuth();
$body = getJson();

$slug            = sanitize($body['service_slug']    ?? '');
$idempotencyKey  = sanitize($body['idempotency_key'] ?? '');
$inputData       = $body['input_data'] ?? [];

if (!$slug || !$idempotencyKey) {
    jsonError('Missing required fields');
}

// Validate idempotency key format (UUID v4)
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyKey)) {
    jsonError('Invalid idempotency key format');
}

// ── Check idempotency — already generated? ────────────────────
$existing = DB::run(
    "SELECT id FROM service_generations WHERE idempotency_key = ? AND user_id = ?",
    [$idempotencyKey, $user['id']]
)->fetch();

if ($existing) {
    jsonOk([
        'generation_id' => $existing['id'],
        'already_done'  => true,
        'balance'       => (float) DB::run("SELECT wallet FROM users WHERE id = ?", [$user['id']])->fetchColumn(),
    ]);
}

// ── Fetch service ─────────────────────────────────────────────
$service = DB::run(
    "SELECT * FROM services WHERE slug = ? AND is_active = 1",
    [$slug]
)->fetch();

if (!$service) {
    jsonError('Service not found or unavailable', 404);
}

$price = (float) $service['price'];

// ── Atomic deduct + generate ──────────────────────────────────
$pdo = DB::get();

try {
    $pdo->beginTransaction();

    // Lock user row
    $lockedUser = DB::run(
        "SELECT id, wallet FROM users WHERE id = ? FOR UPDATE",
        [$user['id']]
    )->fetch();

    if ((float) $lockedUser['wallet'] < $price) {
        $pdo->rollBack();
        jsonError('Insufficient wallet balance', 402);
    }

    // Deduct wallet
    DB::run(
        "UPDATE users SET wallet = wallet - ? WHERE id = ?",
        [$price, $user['id']]
    );

    $newBalance = (float) DB::run(
        "SELECT wallet FROM users WHERE id = ?",
        [$user['id']]
    )->fetchColumn();

    // Record wallet transaction
    $wtStmt = DB::run(
        "INSERT INTO wallet_transactions
           (user_id, type, amount, balance_after, description, reference_id)
         VALUES (?, 'debit', ?, ?, ?, ?)",
        [$user['id'], $price, $newBalance, "Used service: {$service['name']}", $idempotencyKey]
    );
    $wtId = (int) $pdo->lastInsertId();

    // Record generation
    DB::run(
        "INSERT INTO service_generations
           (user_id, service_id, wt_id, input_data, idempotency_key, status)
         VALUES (?, ?, ?, ?, ?, 'complete')",
        [
            $user['id'],
            $service['id'],
            $wtId,
            json_encode($inputData),
            $idempotencyKey,
        ]
    );
    $generationId = (int) $pdo->lastInsertId();

    $pdo->commit();

    jsonOk([
        'generation_id' => $generationId,
        'balance'       => $newBalance,
    ]);

} catch (\PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();

    // Duplicate idempotency key — race condition winner already committed
    if ($e->getCode() === '23000') {
        $existing = DB::run(
            "SELECT id FROM service_generations WHERE idempotency_key = ?",
            [$idempotencyKey]
        )->fetch();
        jsonOk([
            'generation_id' => $existing['id'] ?? 0,
            'already_done'  => true,
            'balance'       => (float) DB::run("SELECT wallet FROM users WHERE id = ?", [$user['id']])->fetchColumn(),
        ]);
    }

    error_log("Generate error: " . $e->getMessage());
    jsonError('Server error', 500);
}
