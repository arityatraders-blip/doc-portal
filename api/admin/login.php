<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method not allowed', 405);
}

$body  = getJson();
$email = sanitize($body['email']    ?? '');
$token = sanitize($body['id_token'] ?? ''); // Firebase ID token for admin login

if (!$email || !$token) {
    jsonError('Missing credentials');
}

// Verify Firebase token
try {
    $payload = FirebaseAuth::verifyIdToken($token);
} catch (\Throwable $e) {
    jsonError('Invalid token', 401);
}

$uid = $payload['uid'] ?? $payload['sub'];

// Check user is admin in DB
$user = DB::run(
    "SELECT * FROM users WHERE firebase_uid = ? AND role = 'admin' AND status = 'active'",
    [$uid]
)->fetch();

if (!$user) {
    jsonError('Not authorized as admin', 403);
}

// Create admin session
session_start();
$sessionToken = bin2hex(random_bytes(32));
$lifetime     = (int) env('SESSION_LIFETIME', 3600);
$ip           = $_SERVER['REMOTE_ADDR'] ?? '';

DB::run(
    "INSERT INTO admin_sessions (user_id, token, ip, expires_at)
     VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? SECOND))",
    [$user['id'], $sessionToken, $ip, $lifetime]
);

$_SESSION['admin_token'] = $sessionToken;

jsonOk(['message' => 'Logged in', 'name' => $user['name'] ?? $user['email']]);
