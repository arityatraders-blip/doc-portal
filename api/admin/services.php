<?php
declare(strict_types=1);
define('JSON_API', true);
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/admin-auth.php';

setCorsHeaders();
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $rows = DB::run("SELECT * FROM services ORDER BY id")->fetchAll();
    jsonOk(['services' => $rows]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body      = getJson();
    $serviceId = (int)($body['id']        ?? 0);
    $price     = (float)($body['price']   ?? -1);
    $isActive  = isset($body['is_active']) ? (int)(bool)$body['is_active'] : null;

    if (!$serviceId) jsonError('Missing service id');

    $updates = [];
    $params  = [];

    if ($price >= 0) {
        $updates[] = 'price = ?';
        $params[]  = $price;
    }
    if ($isActive !== null) {
        $updates[] = 'is_active = ?';
        $params[]  = $isActive;
    }
    if (empty($updates)) jsonError('Nothing to update');

    $params[] = $serviceId;
    DB::run("UPDATE services SET " . implode(', ', $updates) . " WHERE id = ?", $params);

    jsonOk(['message' => 'Service updated']);
}

jsonError('Method not allowed', 405);
