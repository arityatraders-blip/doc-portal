<?php
declare(strict_types=1);
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/env.php';

function requireAdmin(): array
{
    session_start();

    $token = $_SESSION['admin_token'] ?? null;
    if (!$token) {
        if (defined('JSON_API')) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Admin auth required']);
            exit;
        }
        header('Location: /' . env('ADMIN_SECRET_PATH', 'secureadmin7x') . '/login.php');
        exit;
    }

    $session = DB::run(
        "SELECT s.*, u.id as uid, u.email, u.role
         FROM admin_sessions s
         JOIN users u ON u.id = s.user_id
         WHERE s.token = ? AND s.expires_at > NOW()",
        [$token]
    )->fetch();

    if (!$session || $session['role'] !== 'admin') {
        session_destroy();
        if (defined('JSON_API')) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }
        header('Location: /' . env('ADMIN_SECRET_PATH', 'secureadmin7x') . '/login.php');
        exit;
    }

    // Refresh session expiry
    DB::run(
        "UPDATE admin_sessions SET expires_at = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE token = ?",
        [(int) env('SESSION_LIFETIME', 3600), $token]
    );

    return $session;
}
