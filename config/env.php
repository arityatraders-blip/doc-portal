<?php
/**
 * Lightweight .env loader.
 * Reads KEY=VALUE pairs; skips comments & blank lines.
 */
declare(strict_types=1);

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return; // server may inject env vars directly
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key]    = $value;
            putenv("{$key}={$value}");
        }
    }
}

loadEnv(dirname(__DIR__) . '/.env');

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}
