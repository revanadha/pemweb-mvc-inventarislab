<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class UserRepository {
    private ?PDO $db;
    private string $fallbackFile;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->fallbackFile = dirname(__DIR__, 2) . '/storage/app/fallback/users.json';
    }

    public function findByEmail(string $email): ?array {
        $normalizedEmail = strtolower(trim($email));

        if ($this->db) {
            try {
                $stmt = $this->db->prepare("SELECT id, name, email, password, role, created_at FROM users WHERE email = :email LIMIT 1");
                $stmt->execute(['email' => $normalizedEmail]);
                $res = $stmt->fetch();
                return $res ?: null;
            } catch (\Exception $e) {
                // Fallback to local JSON store if table is not created yet
            }
        }

        foreach ($this->readFallbackUsers() as $user) {
            if (strtolower((string)($user['email'] ?? '')) === $normalizedEmail) {
                return $user;
            }
        }
        return null;
    }

    public function findById(int $id): ?array {
        if ($this->db) {
            try {
                $stmt = $this->db->prepare("SELECT id, name, email, password, role, created_at FROM users WHERE id = :id LIMIT 1");
                $stmt->execute(['id' => $id]);
                $res = $stmt->fetch();
                return $res ?: null;
            } catch (\Exception $e) {
                // Fallback
            }
        }

        foreach ($this->readFallbackUsers() as $user) {
            if ((int)($user['id'] ?? 0) === $id) {
                return $user;
            }
        }
        return null;
    }

    public function create(array $data): int {
        $email = strtolower(trim($data['email']));
        $role = $data['role'] ?? 'mahasiswa';
        $now = date('Y-m-d H:i:s');

        if ($this->db) {
            try {
                $stmt = $this->db->prepare("
                    INSERT INTO users (name, email, password, role)
                    VALUES (:name, :email, :password, :role)
                ");
                $stmt->execute([
                    'name' => $data['name'],
                    'email' => $email,
                    'password' => $data['password'],
                    'role' => $role,
                ]);
                return (int)$this->db->lastInsertId();
            } catch (\Exception $e) {
                // Fallback
            }
        }

        $users = $this->readFallbackUsers();
        $maxId = 0;
        foreach ($users as $u) {
            $maxId = max($maxId, (int)($u['id'] ?? 0));
        }
        $nextId = $maxId + 1;

        $users[] = [
            'id' => $nextId,
            'name' => $data['name'],
            'email' => $email,
            'password' => $data['password'],
            'role' => $role,
            'created_at' => $now,
        ];

        $this->writeFallbackUsers($users);
        return $nextId;
    }

    private function readFallbackUsers(): array {
        $dir = dirname($this->fallbackFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        if (!is_file($this->fallbackFile)) {
            $seed = [
                [
                    'id' => 1,
                    'name' => 'Admin Laboratorium',
                    'email' => 'admin@lab.ac.id',
                    'password' => password_hash('admin123', PASSWORD_BCRYPT),
                    'role' => 'admin',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                [
                    'id' => 2,
                    'name' => 'Mahasiswa Lab',
                    'email' => 'mahasiswa@lab.ac.id',
                    'password' => password_hash('mahasiswa123', PASSWORD_BCRYPT),
                    'role' => 'mahasiswa',
                    'created_at' => date('Y-m-d H:i:s'),
                ],
            ];
            $this->writeFallbackUsers($seed);
            return $seed;
        }

        $raw = @file_get_contents($this->fallbackFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    private function writeFallbackUsers(array $users): void {
        $dir = dirname($this->fallbackFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(
            $this->fallbackFile,
            json_encode(array_values($users), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
