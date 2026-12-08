<?php

namespace App\Core;

class FileStorage {
    private string $diskName;
    private array $diskConfig;
    private array $uploadConfig;

    private function __construct(string $diskName, array $diskConfig, array $uploadConfig) {
        $this->diskName = $diskName;
        $this->diskConfig = $diskConfig;
        $this->uploadConfig = $uploadConfig;
    }

    public static function disk(?string $disk = null): self {
        $config = require dirname(__DIR__) . '/config/storage.php';
        $targetDisk = $disk ?? ($config['default'] ?? 'public');

        if (!isset($config['disks'][$targetDisk])) {
            throw new \InvalidArgumentException("Disk storage '{$targetDisk}' tidak ditemukan.");
        }

        return new self($targetDisk, $config['disks'][$targetDisk], $config['upload']);
    }

    public function validateUpload(array $file, ?array $allowedMimes = null, ?int $maxSizeBytes = null): array {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal yang diizinkan.',
                UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
                UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih untuk diunggah.',
                default => 'Gagal mengunggah file (kode error: ' . $error . ').',
            };
            throw new \InvalidArgumentException($message);
        }

        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new \InvalidArgumentException('Sumber file upload tidak valid.');
        }

        $size = (int)($file['size'] ?? 0);
        $maxBytes = $maxSizeBytes ?? (int)$this->uploadConfig['max_size'];
        if ($size <= 0) {
            throw new \InvalidArgumentException('File yang diunggah kosong.');
        }
        if ($size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 2);
            throw new \InvalidArgumentException("Ukuran file terlalu besar. Maksimal {$maxMb} MB.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpName) ?: '';
        $mimeMap = $allowedMimes ?? $this->uploadConfig['allowed_mimes'];

        if (!isset($mimeMap[$detectedMime])) {
            $allowedList = implode(', ', array_unique(array_values($mimeMap)));
            throw new \InvalidArgumentException("Tipe file tidak valid ({$detectedMime}). Tipe yang diizinkan: {$allowedList}.");
        }

        $originalName = (string)($file['name'] ?? '');
        $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $validExtensions = array_unique(array_values($mimeMap));
        if (in_array('jpg', $validExtensions, true)) {
            $validExtensions[] = 'jpeg';
        }
        if ($originalExt !== '' && !in_array($originalExt, $validExtensions, true)) {
            throw new \InvalidArgumentException("Ekstensi file (.{$originalExt}) tidak diizinkan.");
        }

        return [
            'mime_type' => $detectedMime,
            'extension' => $mimeMap[$detectedMime],
            'size' => $size,
        ];
    }

    public function putUploadedFile(
        array $file,
        string $directory = 'alat',
        ?array $allowedMimes = null,
        ?int $maxSizeBytes = null
    ): array {
        $meta = $this->validateUpload($file, $allowedMimes, $maxSizeBytes);
        $cleanDir = $this->sanitizeRelativePath($directory);
        $rootDir = rtrim(str_replace('\\', '/', $this->diskConfig['root']), '/');
        $targetDir = $cleanDir !== '' ? $rootDir . '/' . $cleanDir : $rootDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Gagal membuat direktori penyimpanan.');
        }

        $prefix = $cleanDir !== '' ? basename($cleanDir) : 'file';
        $filename = sprintf('%s_%s_%s.%s', $prefix, date('Ymd_His'), bin2hex(random_bytes(8)), $meta['extension']);
        $relativePath = $cleanDir !== '' ? $cleanDir . '/' . $filename : $filename;
        $destination = $targetDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new \RuntimeException('Gagal memindahkan file yang diunggah ke disk.');
        }

        return [
            'disk' => $this->diskName,
            'path' => $relativePath,
            'filename' => $filename,
            'original_name' => basename((string)($file['name'] ?? $filename)),
            'mime_type' => $meta['mime_type'],
            'size' => $meta['size'],
            'url' => $this->url($relativePath),
        ];
    }

    public function exists(?string $relativePath): bool {
        $fullPath = $this->resolveFullPath($relativePath);
        return $fullPath !== null && is_file($fullPath);
    }

    public function delete(?string $relativePath): bool {
        $fullPath = $this->resolveFullPath($relativePath);
        if ($fullPath !== null && is_file($fullPath)) {
            return @unlink($fullPath);
        }
        return false;
    }

    public function url(?string $relativePath): ?string {
        $prefix = $this->diskConfig['url_prefix'] ?? null;
        if (empty($prefix) || empty($relativePath)) {
            return null;
        }

        if (!$this->exists($relativePath)) {
            return null;
        }

        $clean = $this->sanitizeRelativePath($relativePath);
        return full_url(rtrim($prefix, '/') . '/' . $clean);
    }

    private function sanitizeRelativePath(string $path): string {
        $normalized = str_replace('\\', '/', $path);
        $segments = array_filter(explode('/', $normalized), function ($seg) {
            return $seg !== '' && $seg !== '.' && $seg !== '..';
        });
        $cleanSegments = array_map(function ($seg) {
            return preg_replace('/[^a-zA-Z0-9._\-]/', '', $seg);
        }, $segments);
        return implode('/', array_filter($cleanSegments, fn($s) => $s !== ''));
    }

    private function resolveFullPath(?string $relativePath): ?string {
        if ($relativePath === null || trim($relativePath) === '') {
            return null;
        }

        $clean = $this->sanitizeRelativePath($relativePath);
        if ($clean === '') {
            return null;
        }

        $rootDir = rtrim(str_replace('\\', '/', $this->diskConfig['root']), '/');
        $fullPath = $rootDir . '/' . $clean;

        // Verify resolved path stays inside disk root
        $realRoot = realpath($rootDir);
        $realTargetDir = realpath(dirname($fullPath));
        if ($realRoot !== false && $realTargetDir !== false) {
            $normRoot = str_replace('\\', '/', $realRoot);
            $normDir = str_replace('\\', '/', $realTargetDir);
            if (!str_starts_with($normDir, $normRoot)) {
                return null;
            }
        }

        return $fullPath;
    }
}
