<?php

namespace App\Core;

class Jwt {
    private static ?array $config = null;

    private static function getConfig(): array {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/jwt.php';
        }
        return self::$config;
    }

    /**
     * Generate a signed HS256 JWT token
     */
    public static function encode(array $claims, ?int $ttl = null): array {
        $config = self::getConfig();
        $now = time();
        $expiresIn = $ttl ?? $config['ttl'];
        $exp = $now + $expiresIn;
        $jti = bin2hex(random_bytes(16));

        $header = [
            'typ' => 'JWT',
            'alg' => $config['algo'],
        ];

        $payload = array_merge([
            'iss' => $config['issuer'],
            'iat' => $now,
            'nbf' => $now,
            'exp' => $exp,
            'jti' => $jti,
        ], $claims);

        $encodedHeader = self::base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));

        $signingInput = $encodedHeader . '.' . $encodedPayload;
        $signature = hash_hmac('sha256', $signingInput, $config['secret'], true);
        $encodedSignature = self::base64UrlEncode($signature);

        return [
            'token' => $signingInput . '.' . $encodedSignature,
            'jti' => $jti,
            'iat' => $now,
            'exp' => $exp,
            'expires_in' => $expiresIn,
        ];
    }

    /**
     * Verify signature, algorithm, and timestamps, then return decoded payload
     */
    public static function decode(string $token): array {
        $config = self::getConfig();
        $parts = explode('.', trim($token));

        if (count($parts) !== 3) {
            throw new \RuntimeException('Format token JWT tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $headerJson = self::base64UrlDecode($encodedHeader);
        $header = json_decode($headerJson, true);
        if (!is_array($header) || ($header['typ'] ?? '') !== 'JWT' || ($header['alg'] ?? '') !== $config['algo']) {
            throw new \RuntimeException('Header atau algoritma token JWT tidak didukung.');
        }

        $signingInput = $encodedHeader . '.' . $encodedPayload;
        $expectedSignature = hash_hmac('sha256', $signingInput, $config['secret'], true);
        $providedSignature = self::base64UrlDecode($encodedSignature);

        if (!hash_equals($expectedSignature, $providedSignature)) {
            throw new \RuntimeException('Signature token JWT tidak valid.');
        }

        $payloadJson = self::base64UrlDecode($encodedPayload);
        $payload = json_decode($payloadJson, true);
        if (!is_array($payload)) {
            throw new \RuntimeException('Payload token JWT tidak valid.');
        }

        $now = time();
        if (isset($payload['nbf']) && $now < (int)$payload['nbf']) {
            throw new \RuntimeException('Token JWT belum aktif.');
        }

        if (!isset($payload['exp']) || $now >= (int)$payload['exp']) {
            throw new \RuntimeException('Token JWT sudah kedaluwarsa.');
        }

        return $payload;
    }

    private static function base64UrlEncode(string $data): string {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new \RuntimeException('Encoding Base64URL token tidak valid.');
        }
        return $decoded;
    }
}
