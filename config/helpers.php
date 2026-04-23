<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/firebase.php';

// ── JSON response helpers ────────────────────────────────────

function jsonOk(array $data = [], int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => true, ...$data]);
    exit;
}

function jsonError(string $message, int $code = 400): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// ── Auth middleware ───────────────────────────────────────────

/**
 * Verifies Firebase ID token from Authorization header.
 * Returns the MySQL user row, creating the user if first visit.
 */
function requireAuth(): array
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!str_starts_with($authHeader, 'Bearer ')) {
        jsonError('Unauthorized', 401);
    }

    $idToken = substr($authHeader, 7);

    try {
        $payload = FirebaseAuth::verifyIdToken($idToken);
    } catch (\Throwable $e) {
        jsonError('Invalid token: ' . $e->getMessage(), 401);
    }

    $uid   = $payload['uid']   ?? $payload['sub'];
    $email = $payload['email'] ?? '';
    $name  = $payload['name']  ?? null;

    // Upsert user in MySQL
    DB::run(
        "INSERT INTO users (firebase_uid, email, name) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE email = VALUES(email), name = COALESCE(VALUES(name), name)",
        [$uid, $email, $name]
    );

    $user = DB::run(
        "SELECT * FROM users WHERE firebase_uid = ?",
        [$uid]
    )->fetch();

    if (!$user || $user['status'] === 'blocked') {
        jsonError('Account blocked', 403);
    }

    return $user;
}

// ── Input sanitisation ────────────────────────────────────────

function sanitize(mixed $value): string
{
    return htmlspecialchars(strip_tags((string) $value), ENT_QUOTES, 'UTF-8');
}

function getJson(): array
{
    $raw = file_get_contents('php://input');
    return json_decode($raw ?: '{}', true) ?? [];
}

// ── CORS (dev/same-origin) ────────────────────────────────────

function setCorsHeaders(): void
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = env('APP_URL', '');
    if ($origin === $allowed || env('APP_ENV') === 'development') {
        header("Access-Control-Allow-Origin: {$origin}");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}
