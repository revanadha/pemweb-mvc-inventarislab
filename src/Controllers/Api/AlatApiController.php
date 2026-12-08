<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\FileStorage;
use App\Repositories\AlatRepository;

class AlatApiController extends Controller {
    private AlatRepository $alatRepo;

    public function __construct() {
        $this->alatRepo = new AlatRepository();
    }

    public function index(): void {
        $keyword = isset($_GET['q']) ? trim((string)$_GET['q']) : null;
        $labId = isset($_GET['lab_id']) && $_GET['lab_id'] !== '' ? (int)$_GET['lab_id'] : null;

        $items = $this->alatRepo->getAll($keyword, $labId);
        $storage = FileStorage::disk('public');

        $formatted = array_map(fn(array $item) => $this->formatAlat($item, $storage), $items);

        $this->json([
            'success' => true,
            'message' => 'Daftar inventaris alat.',
            'data' => $formatted,
        ], 200);
    }

    public function show(string $id): void {
        $alat = $this->alatRepo->findById((int)$id);
        if (!$alat) {
            $this->json([
                'success' => false,
                'message' => 'Data alat tidak ditemukan.',
            ], 404);
        }

        $storage = FileStorage::disk('public');

        $this->json([
            'success' => true,
            'message' => 'Detail inventaris alat.',
            'data' => $this->formatAlat($alat, $storage),
        ], 200);
    }

    public function uploadGambar(string $id): void {
        $alat = $this->alatRepo->findById((int)$id);
        if (!$alat) {
            $this->json([
                'success' => false,
                'message' => 'Data alat tidak ditemukan.',
            ], 404);
        }

        $file = $_FILES['gambar'] ?? $_FILES['file'] ?? $_FILES['image'] ?? null;
        if (!is_array($file)) {
            $this->json([
                'success' => false,
                'message' => 'File tidak ditemukan. Gunakan form-data dengan field "gambar" (atau "file" / "image").',
            ], 422);
        }

        $storage = FileStorage::disk('public');

        try {
            $uploaded = $storage->putUploadedFile($file, 'alat');
        } catch (\InvalidArgumentException $e) {
            $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\RuntimeException $e) {
            $this->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }

        $oldGambar = $alat['gambar'] ?? null;
        if (!empty($oldGambar) && $storage->exists($oldGambar)) {
            $storage->delete($oldGambar);
        }

        $this->alatRepo->updateGambar((int)$id, $uploaded['path']);

        $this->json([
            'success' => true,
            'message' => 'Gambar alat berhasil diunggah.',
            'data' => [
                'alat_id' => (int)$id,
                'nama_alat' => $alat['nama_alat'],
                'file' => $uploaded,
            ],
        ], 200);
    }

    public function deleteGambar(string $id): void {
        $alat = $this->alatRepo->findById((int)$id);
        if (!$alat) {
            $this->json([
                'success' => false,
                'message' => 'Data alat tidak ditemukan.',
            ], 404);
        }

        $storage = FileStorage::disk('public');
        $oldGambar = $alat['gambar'] ?? null;
        $deletedFromDisk = false;

        if (!empty($oldGambar) && $storage->exists($oldGambar)) {
            $deletedFromDisk = $storage->delete($oldGambar);
        }

        $this->alatRepo->updateGambar((int)$id, null);

        $this->json([
            'success' => true,
            'message' => 'Gambar alat berhasil dihapus.',
            'data' => [
                'alat_id' => (int)$id,
                'deleted_from_disk' => $deletedFromDisk,
            ],
        ], 200);
    }

    private function formatAlat(array $alat, FileStorage $storage): array {
        $alat['id'] = (int)$alat['id'];
        $alat['id_lab'] = (int)$alat['id_lab'];
        $alat['jumlah'] = (int)$alat['jumlah'];
        $alat['gambar_url'] = $storage->url($alat['gambar'] ?? null);
        return $alat;
    }
}
