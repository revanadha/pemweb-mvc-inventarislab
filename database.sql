-- ============================================================
-- SQL Schema: Sistem Inventaris & Peminjaman Alat Lab Terpadu
-- Database: inventaris_lab
-- ============================================================

CREATE DATABASE IF NOT EXISTS `inventaris_lab` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `inventaris_lab`;

-- ------------------------------------------------------------
-- Drop Tabel (Urutan Anak ke Induk)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `jwt_blacklist`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `alat`;
DROP TABLE IF EXISTS `mahasiswa`;
DROP TABLE IF EXISTS `laboratorium`;

-- ------------------------------------------------------------
-- Tabel 1: Laboratorium (Tabel Induk)
-- ------------------------------------------------------------
CREATE TABLE `laboratorium` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_lab` VARCHAR(20) NOT NULL UNIQUE,
    `nama_lab` VARCHAR(100) NOT NULL,
    `lokasi` VARCHAR(100) NOT NULL,
    `kapasitas` INT DEFAULT 0,
    `kepala_lab` VARCHAR(100) NULL,
    `deskripsi` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel 2: Alat (Tabel Anak berelasi Foreign Key ke Laboratorium)
-- ------------------------------------------------------------
CREATE TABLE `alat` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_alat` VARCHAR(30) NOT NULL UNIQUE,
    `nama_alat` VARCHAR(150) NOT NULL,
    `id_lab` INT NOT NULL,
    `kategori` VARCHAR(50) DEFAULT 'Umum',
    `jumlah` INT DEFAULT 0,
    `kondisi` ENUM('Baik', 'Perbaikan', 'Rusak') DEFAULT 'Baik',
    `status` ENUM('Tersedia', 'Dipinjam', 'Dalam Perbaikan') DEFAULT 'Tersedia',
    `deskripsi` TEXT NULL,
    `gambar` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_alat_lab` FOREIGN KEY (`id_lab`) REFERENCES `laboratorium` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel 3: Mahasiswa (Pendukung Sirkulasi Peminjaman)
-- ------------------------------------------------------------
CREATE TABLE `mahasiswa` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nim` VARCHAR(20) NOT NULL UNIQUE,
    `nama` VARCHAR(100) NOT NULL,
    `prodi` VARCHAR(80) NOT NULL,
    `email` VARCHAR(100) NULL,
    `no_telp` VARCHAR(20) NULL,
    `status` ENUM('Aktif', 'Nonaktif') DEFAULT 'Aktif',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel 4: Peminjaman (Transaksi Relasi Mahasiswa & Alat)
-- ------------------------------------------------------------
CREATE TABLE `peminjaman` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_transaksi` VARCHAR(30) NOT NULL UNIQUE,
    `id_mahasiswa` INT NOT NULL,
    `id_alat` INT NOT NULL,
    `tanggal_pinjam` DATE NOT NULL,
    `tanggal_kembali` DATE NULL,
    `jumlah` INT DEFAULT 1,
    `status` ENUM('Dipinjam', 'Kembali', 'Menunggu', 'Ditolak') DEFAULT 'Dipinjam',
    `catatan` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pinjam_mhs` FOREIGN KEY (`id_mahasiswa`) REFERENCES `mahasiswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pinjam_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel 5: Users (Autentikasi JWT)
-- ------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'mahasiswa') NOT NULL DEFAULT 'mahasiswa',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel 6: JWT Blacklist (Revokasi Token Saat Logout)
-- ------------------------------------------------------------
CREATE TABLE `jwt_blacklist` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `jti` VARCHAR(64) NOT NULL UNIQUE,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- Data Awal / Sample Seeder
-- ============================================================

INSERT INTO `laboratorium` (`id`, `kode_lab`, `nama_lab`, `lokasi`, `kapasitas`, `kepala_lab`, `deskripsi`) VALUES
(1, 'LAB-KOM-01', 'Lab Komputer Dasar', 'Gedung B Lt. 2', 40, 'Dr. Hendra Wijaya, M.Kom', 'Fasilitas praktikum pemrograman dasar, basis data, dan algoritma.'),
(2, 'LAB-NET-02', 'Lab Jaringan & Siber', 'Gedung B Lt. 3', 30, 'Ir. Maya Safitri, M.T', 'Dilengkapi perangkat switch, router enterprise, server rack, dan firewall.'),
(3, 'LAB-RPL-03', 'Lab Rekayasa Perangkat Lunak', 'Gedung C Lt. 1', 35, 'Rian Hidayat, S.Kom, M.Cs', 'Pengembangan sistem informasi, riset UI/UX, dan peranti lunak cerdas.'),
(4, 'LAB-IOT-04', 'Lab Elektronika & IoT', 'Gedung A Lt. 2', 25, 'Ahmad Fauzi, M.T', 'Eksperimen mikrokontroler, instrumen elektronika, sensor, dan peranti IoT.');

INSERT INTO `alat` (`id`, `kode_alat`, `nama_alat`, `id_lab`, `kategori`, `jumlah`, `kondisi`, `status`, `deskripsi`) VALUES
(1, 'AL-ROUT-01', 'Cisco Router 2901 Integrated Services', 2, 'Networking', 12, 'Baik', 'Tersedia', 'Router modular enterprise untuk praktikum konfigurasi routing static, OSPF, dan VLAN.'),
(2, 'AL-OSC-02', 'Digital Oscilloscope 100MHz 2-Channel', 4, 'Elektronika', 8, 'Baik', 'Tersedia', 'Alat ukur sinyal tegangan digital dengan layar warna untuk praktikum elektronika analog & digital.'),
(3, 'AL-VR-03', 'Oculus Quest 2 VR Headset 256GB', 3, 'Multimedia', 5, 'Baik', 'Tersedia', 'Perangkat virtual reality untuk praktikum pengembangan game dan immersive software.'),
(4, 'AL-SERV-04', 'Server Rack Dell PowerEdge R740', 2, 'Server', 2, 'Baik', 'Tersedia', 'Server rak 2U untuk praktikum virtualisasi, sistem operasi jaringan, dan cloud computing.'),
(5, 'AL-IOT-05', 'Raspberry Pi 4 Model B 8GB Starter Kit', 4, 'IoT & Embedded', 20, 'Baik', 'Tersedia', 'Single-board computer untuk praktikum automasi IoT, embedded Linux, dan sensor gateway.'),
(6, 'AL-PC-06', 'Workstation PC Intel Core i7 32GB RTX 3060', 1, 'Komputer', 35, 'Baik', 'Tersedia', 'Unit komputer grafis tinggi untuk komputasi berat, machine learning, dan rendering grafis.'),
(7, 'AL-SOLD-07', 'Soldering Station Digital ESD Safe', 4, 'Alat Praktikum', 15, 'Perbaikan', 'Dalam Perbaikan', 'Stasiun solder temperatur teratur untuk perakitan sirkuit PCB komponen elektronika.');

INSERT INTO `mahasiswa` (`id`, `nim`, `nama`, `prodi`, `email`, `no_telp`, `status`) VALUES
(1, '2400018001', 'Muhammad Rizky Pratama', 'Informatika', 'rizky.pratama@student.ac.id', '081234567890', 'Aktif'),
(2, '2400018025', 'Siti Aisyah Nurhaliza', 'Sistem Informasi', 'aisyah.nurhaliza@student.ac.id', '081298765432', 'Aktif'),
(3, '2400018042', 'Fajar Nugraha', 'Informatika', 'fajar.nugraha@student.ac.id', '081377889900', 'Aktif'),
(4, '2400018060', 'Amanda Putri Lestari', 'Teknik Elektro', 'amanda.putri@student.ac.id', '081566778899', 'Aktif');

INSERT INTO `peminjaman` (`id`, `kode_transaksi`, `id_mahasiswa`, `id_alat`, `tanggal_pinjam`, `tanggal_kembali`, `jumlah`, `status`, `catatan`) VALUES
(1, 'TRX-202611-001', 1, 1, '2026-11-01', '2026-11-05', 2, 'Dipinjam', 'Praktikum jaringan komputer mandiri.'),
(2, 'TRX-202611-002', 2, 3, '2026-11-02', '2026-11-04', 1, 'Dipinjam', 'Tugas akhir simulasi interaktif VR.'),
(3, 'TRX-202610-025', 3, 2, '2026-10-25', '2026-10-28', 1, 'Kembali', 'Alat dikembalikan dalam kondisi baik.');

-- Akun Default JWT:
-- admin@lab.ac.id     / admin123     (role: admin)
-- mahasiswa@lab.ac.id / mahasiswa123 (role: mahasiswa)
INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`) VALUES
(1, 'Admin Laboratorium', 'admin@lab.ac.id', '$2y$10$Tcrgy3yWNF70SKb5/9WuAeYVI4i1jfQejsNZYiarRs9rwtmEXxrV2', 'admin'),
(2, 'Mahasiswa Lab', 'mahasiswa@lab.ac.id', '$2y$10$nEdRArVwtQj8Z/FEkU.W2OgMXqwH5UpBjo21kxUz1U79FM5lawOPG', 'mahasiswa');
