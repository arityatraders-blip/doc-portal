<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();
$user = requireAuth();

jsonOk(['balance' => (float) $user['wallet']]);
