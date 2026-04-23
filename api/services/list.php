<?php
declare(strict_types=1);
require_once __DIR__ . '/../../config/helpers.php';

setCorsHeaders();
requireAuth(); // must be logged in

$services = DB::run(
    "SELECT id, slug, name, description, price, is_active FROM services ORDER BY id"
)->fetchAll();

jsonOk(['services' => $services]);
