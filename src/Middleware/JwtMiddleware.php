<?php

namespace App\Middleware;

use App\Core\Jwt;
use App\Repositories\TokenBlacklistRepository;

class JwtMiddleware {
    /**
     * Validate Bearer JWT token and enforce optional role restriction
     */
    public static function authenticate(?array $allowedRoles = null): array {
        $token = get_bearer_token();
        if ($token === null) {
            json_response([
                'success' => false,
                'message' => 'Token autentikasi tidak ditemukan. Sertakan header Authorization: Bearer <token>.',
            ], 401);
        }

        try {
            $payload = Jwt::decode($token);
        } catch (\Throwable $e) {
            json_response([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }

        $jti = (string)($payload['jti'] ?? '');
        $blacklistRepo = new TokenBlacklistRepository();
        if ($jti === '' || $blacklistRepo->isBlacklisted($jti, $token)) {
            json_response([
                'success' => false,
                'message' => 'Token sudah tidak berlaku (telah logout).',
            ], 401);
        }

        if ($allowedRoles !== null && !in_array($payload['role'] ?? '', $allowedRoles, true)) {
            json_response([
                'success' => false,
                'message' => 'Akses ditolak. Role tidak memiliki izin.',
            ], 403);
        }

        $authContext = [
            'payload' => $payload,
            'token' => $token,
        ];
        $_REQUEST['_jwt_auth'] = $authContext;

        return $authContext;
    }
}
