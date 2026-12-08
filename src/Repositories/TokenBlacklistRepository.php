<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class TokenBlacklistRepository {
    private ?PDO $db;
    private string $fallbackFile;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->fallbackFile = dirname(__DIR__, 2) . '/storage/app/fallback/jwt_blacklist.json';
    }

    public function blacklist(string $jti, string $token, int $expiresAtTimestamp): void {
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', $expiresAtTimestamp);

        if ($this->db) {
            try {
                $stmt = $this->db->prepare("
                    INSERT INTO jwt_blacklist (jti, token_hash, expires_at)
                    VALUES (:jti, :token_hash, :expires_at)
                    ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at)
                ");
                $stmt->execute([
                    'jti' => $jti,
                    'token_hash' => $tokenHash,
                    'expires_at' => $expiresAt,
                ]);
                $this->pruneExpired();
                return;
            } catch (\Exception $e) {
                // Fallback to JSON file
            }
        }

        $items = $this->readFallback();
        $now = time();
        $items = array_filter($items, fn($item) => (int)($item['exp'] ?? 0) > $now);
        $items[$jti] = [
            'jti' => $jti,
            'token_hash' => $tokenHash,
            'exp' => $expiresAtTimestamp,
            'blacklisted_at' => date('Y-m-d H:i:s'),
        ];
        $this->writeFallback($items);
    }

    public function isBlacklisted(string $jti, ?string $token = null): bool {
        $tokenHash = $token !== null ? hash('sha256', $token) : '';

        if ($this->db) {
            try {
                if ($tokenHash !== '') {
                    $stmt = $this->db->prepare("
                        SELECT id FROM jwt_blacklist
                        WHERE (jti = :jti OR token_hash = :token_hash) AND expires_at > NOW()
                        LIMIT 1
                    ");
                    $stmt->execute(['jti' => $jti, 'token_hash' => $tokenHash]);
                } else {
                    $stmt = $this->db->prepare("
                        SELECT id FROM jwt_blacklist
                        WHERE jti = :jti AND expires_at > NOW()
                        LIMIT 1
                    ");
                    $stmt->execute(['jti' => $jti]);
                }
                return $stmt->fetch() !== false;
            } catch (\Exception $e) {
                // Fallback to JSON file
            }
        }

        $items = $this->readFallback();
        $now = time();

        if (isset($items[$jti]) && (int)($items[$jti]['exp'] ?? 0) > $now) {
            return true;
        }

        if ($tokenHash !== '') {
            foreach ($items as $entry) {
                if (($entry['token_hash'] ?? '') === $tokenHash && (int)($entry['exp'] ?? 0) > $now) {
                    return true;
                }
            }
        }

        return false;
    }

    public function pruneExpired(): void {
        if ($this->db) {
            try {
                $this->db->exec("DELETE FROM jwt_blacklist WHERE expires_at <= NOW()");
                return;
            } catch (\Exception $e) {
                // Fallback
            }
        }

        $items = $this->readFallback();
        $now = time();
        $filtered = array_filter($items, fn($item) => (int)($item['exp'] ?? 0) > $now);
        if (count($filtered) !== count($items)) {
            $this->writeFallback($filtered);
        }
    }

    private function readFallback(): array {
        if (!is_file($this->fallbackFile)) {
            return [];
        }
        $raw = @file_get_contents($this->fallbackFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    private function writeFallback(array $items): void {
        $dir = dirname($this->fallbackFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents(
            $this->fallbackFile,
            json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }
}
