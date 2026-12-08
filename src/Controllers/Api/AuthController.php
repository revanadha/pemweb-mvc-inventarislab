<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Jwt;
use App\Repositories\TokenBlacklistRepository;
use App\Repositories\UserRepository;

class AuthController extends Controller {
    private UserRepository $userRepo;
    private TokenBlacklistRepository $blacklistRepo;

    public function __construct() {
        $this->userRepo = new UserRepository();
        $this->blacklistRepo = new TokenBlacklistRepository();
    }

    public function register(): void {
        $input = $this->getRequestInput();

        $name = trim((string)($input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');
        $role = strtolower(trim((string)($input['role'] ?? 'mahasiswa')));

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Nama wajib diisi minimal 2 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors['password'] = 'Password minimal 6 karakter.';
        }
        if (!in_array($role, ['admin', 'mahasiswa'], true)) {
            $errors['role'] = 'Role hanya boleh admin atau mahasiswa.';
        }

        if (!empty($errors)) {
            $this->json([
                'success' => false,
                'message' => 'Validasi registrasi gagal.',
                'errors' => $errors,
            ], 422);
        }

        if ($this->userRepo->findByEmail($email) !== null) {
            $this->json([
                'success' => false,
                'message' => 'Email sudah terdaftar.',
            ], 409);
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $userId = $this->userRepo->create([
            'name' => $name,
            'email' => $email,
            'password' => $hashedPassword,
            'role' => $role,
        ]);

        $createdUser = $this->userRepo->findById($userId);

        $this->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => [
                    'id' => (int)($createdUser['id'] ?? $userId),
                    'name' => $createdUser['name'] ?? $name,
                    'email' => $createdUser['email'] ?? $email,
                    'role' => $createdUser['role'] ?? $role,
                    'created_at' => $createdUser['created_at'] ?? date('Y-m-d H:i:s'),
                ],
            ],
        ], 201);
    }

    public function login(): void {
        $input = $this->getRequestInput();

        $email = strtolower(trim((string)($input['email'] ?? '')));
        $password = (string)($input['password'] ?? '');

        $errors = [];
        if ($email === '') {
            $errors['email'] = 'Email wajib diisi.';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        }

        if (!empty($errors)) {
            $this->json([
                'success' => false,
                'message' => 'Email dan password wajib diisi.',
                'errors' => $errors,
            ], 422);
        }

        $user = $this->userRepo->findByEmail($email);
        if ($user === null || !password_verify($password, (string)$user['password'])) {
            $this->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        $jwt = Jwt::encode([
            'sub' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ]);

        $this->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'access_token' => $jwt['token'],
                'token_type' => 'Bearer',
                'expires_in' => $jwt['expires_in'],
                'expires_at' => date('c', $jwt['exp']),
                'user' => [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'created_at' => $user['created_at'] ?? null,
                ],
            ],
        ], 200);
    }

    public function me(): void {
        $auth = $_REQUEST['_jwt_auth'] ?? null;
        $payload = $auth['payload'] ?? [];
        $userId = (int)($payload['sub'] ?? 0);

        $user = $this->userRepo->findById($userId);
        if ($user === null) {
            $this->json([
                'success' => false,
                'message' => 'Pengguna tidak ditemukan.',
            ], 404);
        }

        $this->json([
            'success' => true,
            'message' => 'Data pengguna terautentikasi.',
            'data' => [
                'user' => [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'created_at' => $user['created_at'] ?? null,
                ],
                'token' => [
                    'jti' => $payload['jti'] ?? null,
                    'iat' => $payload['iat'] ?? null,
                    'exp' => $payload['exp'] ?? null,
                    'expires_at' => isset($payload['exp']) ? date('c', (int)$payload['exp']) : null,
                ],
            ],
        ], 200);
    }

    public function logout(): void {
        $auth = $_REQUEST['_jwt_auth'] ?? null;
        $payload = $auth['payload'] ?? [];
        $token = (string)($auth['token'] ?? '');
        $jti = (string)($payload['jti'] ?? '');
        $exp = (int)($payload['exp'] ?? (time() + 3600));

        if ($jti !== '' && $token !== '') {
            $this->blacklistRepo->blacklist($jti, $token, $exp);
        }

        $this->json([
            'success' => true,
            'message' => 'Logout berhasil. Token telah dinonaktifkan.',
        ], 200);
    }
}
