<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();
$user = requireAuth();

jsonOk([
    'user' => [
        'id'         => $user['id'],
        'email'      => $user['email'],
        'name'       => $user['name'],
        'wallet'     => (float) $user['wallet'],
        'created_at' => $user['created_at'],
    ]
]);
