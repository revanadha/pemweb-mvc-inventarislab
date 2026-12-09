# Sistem Inventaris & Peminjaman Alat Laboratorium Terpadu

Proyek aplikasi web & REST API berbasis arsitektur **PHP-MVC** (tanpa framework) dengan database **MySQL** menggunakan **PDO Prepared Statement**, dilengkapi **Autentikasi JWT (HS256)**, **File Storage (Disk Public)**, dan **File Upload** dengan validasi tipe serta ukuran file. mata kuliah Pemrograman Web di Program Studi Informatika, Universitas Muhammadiyah Malang.

---

## Informasi Dosen Pengampu
* **Dosen:** Bella Dwi Mardiana, M.Kom
* **Mata Kuliah:** Pemrograman Web (Pertemuan 7 - Arsitektur PHP-MVC & Pertemuan Lanjutan - JWT, File Storage & Upload)
* **Program Studi:** Informatika - Fakultas Teknik, Universitas Muhammadiyah Malang

---

## Tim Pengembang (Kelompok)

| No. | Nama Mahasiswa | NIM | Peran / Fokus Pengerjaan |
| :---: | :--- | :---: | :--- |
| 1. | **[Bayu Adi Nugroho]** | `[202410370110193]` | Backend Core, Routing, PDO Config, Modul Transaksi & Logika PRG, File Storage & File Upload API  |
| 2. | **[Revansa Adha Dwi Yuliarto]** | `[202410370110218]` | UI/Layouting, Modul Master Data (Laboratorium, Alat, Mahasiswa), Autentikasi JWT|

---

## Arsitektur & Teknologi

* **Bahasa Pemrograman:** PHP (>= 8.0) dengan ekstensi `pdo_mysql`, `fileinfo`, `openssl`, `json`, `mbstring`
* **Arsitektur:** Native MVC (*Model - View - Controller*) + REST API Layer
* **Autentikasi:** Native PHP **JWT (JSON Web Token)** algoritma `HS256` dengan mekanisme **Token Blacklist** saat logout
* **File Storage & Upload:** Abstraction disk `public` (`public/storage/`) dan `local` (`storage/app/`) dengan validasi MIME via `finfo`
* **Database:** MySQL via PDO Driver (*Prepared Statement*) dengan *fallback* otomatis berbasis JSON lokal jika MySQL belum aktif
* **Autoloading:** Native PSR-4 Autoloader (`App\Core\Autoloader`) & definisi `composer.json`
* **Web Server:** PHP Built-in Server atau Apache dengan `mod_rewrite` aktif (`.htaccess`)

---

## Struktur Folder Proyek

```text
pemweb-mvc-inventarislab/
├── composer.json                       # Definisi autoload PSR-4
├── database.sql                        # Skema DDL 6 tabel & data sample
├── public/                             # Single Entry Point web & file publik
│   ├── .htaccess                       # URL Rewrite & penerusan header Authorization
│   ├── index.php                       # Front Controller (Web & API routes)
│   ├── css/
│   │   └── style.css                   # Styling UI tema Dark Slate & Neon Mint
│   └── storage/                        # Disk Public untuk file upload
│       ├── .htaccess                   # Proteksi anti-eksekusi PHP & directory listing
│       └── alat/                       # Folder penyimpanan gambar/thumbnail alat
├── storage/
│   └── app/
│       └── fallback/                   # Penyimpanan JSON fallback saat MySQL nonaktif
├── src/
│   ├── helpers.php                     # Helper XSS (e), base_url, full_url, bearer token, JSON response
│   ├── config/
│   │   ├── database.php                # Koneksi PDO MySQL
│   │   ├── jwt.php                     # Konfigurasi secret, algo HS256, TTL, issuer JWT
│   │   └── storage.php                 # Konfigurasi disk (public, local) & aturan upload
│   ├── Core/
│   │   ├── Autoloader.php              # PSR-4 autoloader
│   │   ├── Controller.php              # Base Controller (render view, json response, parse JSON input)
│   │   ├── FileStorage.php             # Layanan File Storage & validasi File Upload
│   │   ├── Jwt.php                     # Engine JWT HS256 (encode & decode/verifikasi)
│   │   └── Router.php                  # Dispatcher GET/POST/PUT/PATCH/DELETE, CORS & Middleware
│   ├── Middleware/
│   │   └── JwtMiddleware.php           # Proteksi endpoint dengan Bearer JWT & pengecekan blacklist
│   ├── Controllers/
│   │   ├── DashboardController.php
│   │   ├── AlatController.php
│   │   ├── LabController.php
│   │   ├── MahasiswaController.php
│   │   ├── PeminjamanController.php
│   │   └── Api/
│   │       ├── AuthController.php      # Endpoint /api/auth/* (register, login, me, logout)
│   │       └── AlatApiController.php   # Endpoint /api/alat/* & upload/hapus gambar alat
│   ├── Models/
│   │   ├── Alat.php
│   │   ├── Laboratorium.php
│   │   ├── Mahasiswa.php
│   │   ├── Peminjaman.php
│   │   └── User.php                    # Entity user autentikasi (id, name, email, role)
│   └── Repositories/
│       ├── AlatRepository.php
│       ├── LabRepository.php
│       ├── MahasiswaRepository.php
│       ├── PeminjamanRepository.php
│       ├── UserRepository.php          # Query user PDO & fallback JSON
│       └── TokenBlacklistRepository.php # Penyimpanan & validasi token logout (blacklist)
└── views/
    ├── layout/                         # Master layout (header.php, footer.php)
    ├── dashboard/                      # Halaman dashboard ringkasan
    ├── alat/                           # Tampilan inventaris alat
    ├── lab/                            # Tampilan data laboratorium
    ├── mahasiswa/                      # Tampilan data & riwayat mahasiswa
    └── peminjaman/                     # Tampilan transaksi peminjaman
```

---

## Skema Database

Sistem ini menggunakan **6 tabel** yang tersimpan di [database.sql](database.sql):
1. `laboratorium`: Data ruangan laboratorium (`kode_lab`, `nama_lab`, `lokasi`, `kapasitas`, `kepala_lab`).
2. `alat`: Data inventaris alat lab berelasi Foreign Key ke `laboratorium`, kondisi, jumlah stok, dan kolom `gambar` untuk menyimpan path file upload.
3. `mahasiswa`: Data identitas mahasiswa peminjam (`nim`, `nama`, `prodi`, `email`, `no_telp`, `status`).
4. `peminjaman`: Data transaksi peminjaman alat berelasi Foreign Key ke `mahasiswa` dan `alat` (`dipinjam` / `kembali`).
5. `users`: Data akun pengguna autentikasi JWT (`id`, `name`, `email`, `password` bcrypt, `role` `admin`/`mahasiswa`, `created_at`).
6. `jwt_blacklist`: Daftar token yang sudah di-logout (`jti`, `token_hash`, `expires_at`) agar token tersebut ditolak saat digunakan kembali.

---

## Autentikasi JWT (`/api/auth/*`)

Autentikasi API menggunakan **Native PHP JWT (`HS256`)** tanpa dependensi eksternal di [`App\Core\Jwt`](src/Core/Jwt.php), dipadukan dengan [`App\Middleware\JwtMiddleware`](src/Middleware/JwtMiddleware.php) dan [`App\Repositories\TokenBlacklistRepository`](src/Repositories/TokenBlacklistRepository.php).

### Daftar Endpoint Autentikasi

| Method | Endpoint | Auth | Deskripsi | Body / Header |
| :---: | :--- | :---: | :--- | :--- |
| `POST` | `/api/auth/register` | Publik | Registrasi akun baru (`password_hash` BCRYPT) | JSON: `name`, `email`, `password`, `role` *(opsional: `admin` / `mahasiswa`)* |
| `POST` | `/api/auth/login` | Publik | Login dan menghasilkan `access_token` JWT | JSON: `email`, `password` |
| `GET` | `/api/auth/me` | **Bearer JWT** | Mengambil profil user yang sedang login | Header: `Authorization: Bearer <token>` |
| `POST` | `/api/auth/logout` | **Bearer JWT** | Mencabut token ke `jwt_blacklist` sehingga tidak bisa dipakai lagi | Header: `Authorization: Bearer <token>` |

### Akun Default (Seeder)

| Role | Email | Password |
| :--- | :--- | :--- |
| `admin` | `admin@lab.ac.id` | `admin123` |
| `mahasiswa` | `mahasiswa@lab.ac.id` | `mahasiswa123` |

---

## File Storage (Disk Public) & File Upload (`/api/alat/*`)

Layanan penyimpanan file dikelola oleh [`App\Core\FileStorage`](src/Core/FileStorage.php) dengan konfigurasi di [`src/config/storage.php`](src/config/storage.php):

* **Disk `public`:** File disimpan ke direktori `public/storage/alat/` dan dapat diakses langsung melalui URL publik (misalnya `http://localhost:8000/storage/alat/alat_20261208_184500_xxxxxxxx.png`).
* **Keamanan Penyimpanan:** Direktori `public/storage/.htaccess` menonaktifkan *directory indexing* serta memblokir eksekusi skrip `.php`/`.phar` di dalam folder upload.
* **Validasi Upload Ketat:**
  * Memeriksa real MIME type isi file menggunakan `finfo(FILEINFO_MIME_TYPE)` (hanya mengizinkan `image/jpeg`, `image/png`, `image/webp`) serta kecocokan ekstensi file (`jpg`, `jpeg`, `png`, `webp`).
  * Membatasi ukuran file maksimal **2 MB** (`2097152` bytes).
  * Penamaan ulang file secara unik (`alat_<timestamp>_<random_hex>.<ext>`) untuk mencegah penimpaan file dan *path traversal*.
  * Otomatis menghapus file gambar lama dari disk `public` ketika alat diunggah gambar baru atau dihapus.

### Daftar Endpoint Alat & File Upload

| Method | Endpoint | Auth | Deskripsi |
| :---: | :--- | :---: | :--- |
| `GET` | `/api/alat` | **Bearer JWT** | Daftar alat beserta `gambar_url` (mendukung query `?q=` dan `?lab_id=`) |
| `GET` | `/api/alat/{id}` | **Bearer JWT** | Detail 1 alat beserta `gambar_url` |
| `POST` | `/api/alat/{id}/upload` | **Bearer JWT** | Upload gambar/thumbnail alat (`multipart/form-data`, key: `gambar`) |
| `DELETE` | `/api/alat/{id}/upload` | **Bearer JWT** | Menghapus file gambar alat dari disk `public` dan database |

#### Contoh Respons Sukses Upload (`200 OK`)

```json
{
  "success": true,
  "message": "Gambar alat berhasil diunggah.",
  "data": {
    "alat_id": 1,
    "nama_alat": "Cisco Router 2901 Integrated Services",
    "file": {
      "disk": "public",
      "path": "alat/alat_20261208_184500_a1b2c3d4e5f67890.png",
      "filename": "alat_20261208_184500_a1b2c3d4e5f67890.png",
      "original_name": "router.png",
      "mime_type": "image/png",
      "size": 14820,
      "url": "http://localhost:8000/storage/alat/alat_20261208_184500_a1b2c3d4e5f67890.png"
    }
  }
}
```

---

## Fitur Utama & Kepatuhan Teknis

1. **Front Controller & Routing Bersih:**
   * Seluruh lalu lintas request diarahkan melalui `public/index.php`.
   * Endpoint URL bersih tanpa ekstensi file PHP (contoh Web: `/alat`, `/peminjaman`; contoh API: `/api/auth/login`, `/api/alat/1/upload`).
2. **Pemisahan Peran MVC Ketat:**
   * View tidak menjalankan query SQL dan hanya mencetak variabel yang siap tampil via `htmlspecialchars()` (helper `e()`).
   * Controller tipis, bertugas memvalidasi request, memanggil Service/Repository, lalu merender View atau JSON Response.
   * Model/Repository mengelola data menggunakan PDO Prepared Statement untuk mencegah SQL Injection.
3. **Pola PRG (*Post/Redirect/Get*) pada Web UI:**
   * Submit form web menggunakan method HTTP `POST`, divalidasi di controller, lalu dialihkan via `header('Location: ...')` untuk mencegah duplikasi data saat browser di-refresh.
4. **CRUD Lengkap:**
   * Create, Read, Update, dan Delete tersedia pada modul Laboratorium, Alat, Mahasiswa, dan Peminjaman.

---

## Tampilan Aplikasi & Pengujian API (Screenshot)

> Letakkan file screenshot pada folder `docs/screenshots/` sesuai nama file di bawah ini agar langsung tampil di GitHub.

### 1. Web UI (MVC)
* **Dashboard Utama**  
  ![Dashboard](docs/screenshots/01-dashboard.png)
* **Daftar Inventaris Alat**  
  ![Daftar Alat](docs/screenshots/02-alat.png)
* **Transaksi Peminjaman Alat**  
  ![Peminjaman](docs/screenshots/03-peminjaman.png)

### 2. Pengujian API (JWT, File Upload & File Storage)
* **Login & Mendapatkan Token JWT (`POST /api/auth/login`)**  
  ![Login JWT](docs/screenshots/04-api-login-jwt.png)
* **Akses Endpoint Terproteksi (`GET /api/auth/me`)**  
  ![Auth Me](docs/screenshots/05-api-auth-me.png)
* **Upload Gambar Alat (`POST /api/alat/1/upload`) & File Storage (`public/storage/alat/`)**  
  ![Upload Gambar](docs/screenshots/06-api-upload-gambar.png)
* **Logout & Token Blacklist (`POST /api/auth/logout` -> `401 Unauthorized`)**  
  ![Logout Blacklist](docs/screenshots/07-api-logout-blacklist.png)

---

## Panduan Instalasi & Menjalankan Aplikasi

### 1. Kloning Repositori
```bash
git clone https://github.com/revanadha/pemweb-mvc-inventarislab.git
cd pemweb-mvc-inventarislab
```

### 2. Konfigurasi Database (Opsional)
> Aplikasi tetap bisa berjalan dan diuji menggunakan *fallback* penyimpanan JSON lokal di `storage/app/fallback/` apabila MySQL belum dijalankan.

1. Buka MySQL / phpMyAdmin (misal via Laragon).
2. Impor berkas `database.sql` yang tersedia di direktori utama repositori ini (otomatis membuat database `inventaris_lab` beserta 6 tabel dan data sample).
3. Sesuaikan kredensial database pada berkas [`src/config/database.php`](src/config/database.php) jika berbeda dari default (`127.0.0.1`, user `root`, password kosong).

### 3. Menjalankan Server
Arahkan dokumen root server lokal ke folder `public/`:

* **Menggunakan Built-in PHP Server (Terminal):**
  ```bash
  php -S localhost:8000 -t public public/index.php
  ```
  Akses Web UI di browser: `http://localhost:8000`

* **Menggunakan Laragon / XAMPP (Apache):**
  * Letakkan atau tautkan folder di direktori server web (`htdocs` atau `C:\laragon\www`).
  * Akses di browser: `http://localhost/pemweb-mvc-inventarislab/public/`

---

## Panduan Pengujian API di Postman

1. Jalankan server lokal (`php -S localhost:8000 -t public public/index.php`).
2. **Register Akun Baru:**
   * `POST http://localhost:8000/api/auth/register`
   * Body (`raw` $\to$ `JSON`):
     ```json
     {
       "name": "Budi Santoso",
       "email": "budi@lab.ac.id",
       "password": "password123",
       "role": "mahasiswa"
     }
     ```
3. **Login untuk Mendapatkan Token JWT:**
   * `POST http://localhost:8000/api/auth/login`
   * Body (`raw` $\to$ `JSON`): `{"email": "budi@lab.ac.id", "password": "password123"}` (atau gunakan `admin@lab.ac.id` / `admin123`).
   * Salin nilai `data.access_token` dari respons JSON.
4. **Cek Profil User (`/api/auth/me`):**
   * `GET http://localhost:8000/api/auth/me`
   * Tab **Authorization** $\to$ Type: **Bearer Token** $\to$ tempel `access_token`.
5. **Upload Gambar Alat (`/api/alat/1/upload`):**
   * `POST http://localhost:8000/api/alat/1/upload`
   * Tab **Authorization** $\to$ **Bearer Token** (`access_token`).
   * Tab **Body** $\to$ **form-data** $\to$ Key: `gambar` (ubah tipe key menjadi **File**), lalu pilih file gambar `.jpg`/`.png`/`.webp` ($\le$ 2 MB).
   * Klik `data.file.url` pada respons JSON (misal `http://localhost:8000/storage/alat/...`) di browser atau tab baru Postman untuk memastikan file publik dapat dibuka.
   * Uji validasi gagal dengan mengunggah file `.txt` atau file $> 2\text{ MB}$ (harus mengembalikan `422`).
6. **Logout & Uji Token Blacklist:**
   * `POST http://localhost:8000/api/auth/logout` dengan **Bearer Token** yang sama $\to$ mengembalikan `200 OK`.
   * Panggil ulang `GET http://localhost:8000/api/auth/me` dengan token yang sama $\to$ harus ditolak dengan status `401 Unauthorized` (`Token sudah tidak berlaku (telah logout).`).

---

