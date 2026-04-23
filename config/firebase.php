<?php
/**
 * Firebase ID Token verifier (pure PHP — no Firebase Admin SDK required).
 *
 * Flow:
 *  1. Fetch Google's public keys from the well-known endpoint (cached 1h).
 *  2. Decode the JWT header to find the key ID (kid).
 *  3. Verify RS256 signature with the matching public key.
 *  4. Validate claims: iss, aud, exp, iat.
 */
declare(strict_types=1);

require_once __DIR__ . '/env.php';

class FirebaseAuth
{
    private const CERTS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    private const CACHE_FILE = __DIR__ . '/../storage/firebase_certs.json';
    private const CACHE_TTL  = 3600; // seconds

    public static function verifyIdToken(string $idToken): array
    {
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new \InvalidArgumentException('Malformed JWT');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        $header  = json_decode(self::base64UrlDecode($headerB64), true, 512, JSON_THROW_ON_ERROR);
        $payload = json_decode(self::base64UrlDecode($payloadB64), true, 512, JSON_THROW_ON_ERROR);

        // ── 1. Validate header ──────────────────────────────────
        if (($header['alg'] ?? '') !== 'RS256') {
            throw new \RuntimeException('Algorithm must be RS256');
        }

        // ── 2. Validate claims ──────────────────────────────────
        $projectId = env('FIREBASE_PROJECT_ID');
        $now       = time();

        if (($payload['iss'] ?? '') !== "https://securetoken.google.com/{$projectId}") {
            throw new \RuntimeException('Invalid issuer');
        }
        if (($payload['aud'] ?? '') !== $projectId) {
            throw new \RuntimeException('Invalid audience');
        }
        if (($payload['exp'] ?? 0) < $now) {
            throw new \RuntimeException('Token expired');
        }
        if (($payload['iat'] ?? 0) > $now + 300) {
            throw new \RuntimeException('iat is in the future');
        }

        // ── 3. Verify signature ─────────────────────────────────
        $certs = self::getCerts();
        $kid   = $header['kid'] ?? '';
        if (!isset($certs[$kid])) {
            throw new \RuntimeException('Unknown key ID');
        }

        $pubKey = openssl_pkey_get_public($certs[$kid]);
        if (!$pubKey) {
            throw new \RuntimeException('Invalid public key');
        }

        $data      = "{$headerB64}.{$payloadB64}";
        $signature = self::base64UrlDecode($sigB64);

        $result = openssl_verify($data, $signature, $pubKey, OPENSSL_ALGO_SHA256);
        if ($result !== 1) {
            throw new \RuntimeException('Signature verification failed');
        }

        return $payload; // contains uid, email, etc.
    }

    // ── Helpers ─────────────────────────────────────────────────

    private static function getCerts(): array
    {
        // Return cached certs if still fresh
        if (
            file_exists(self::CACHE_FILE) &&
            (time() - filemtime(self::CACHE_FILE)) < self::CACHE_TTL
        ) {
            return json_decode(file_get_contents(self::CACHE_FILE), true);
        }

        $json = file_get_contents(self::CERTS_URL);
        if ($json === false) {
            // Fallback to stale cache
            if (file_exists(self::CACHE_FILE)) {
                return json_decode(file_get_contents(self::CACHE_FILE), true);
            }
            throw new \RuntimeException('Cannot fetch Firebase public keys');
        }

        @mkdir(dirname(self::CACHE_FILE), 0755, true);
        file_put_contents(self::CACHE_FILE, $json);
        return json_decode($json, true);
    }

    private static function base64UrlDecode(string $input): string
    {
        $remainder = strlen($input) % 4;
        if ($remainder) {
            $input .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($input, '-_', '+/'));
    }
}
