# ARSIPKULIAH — STMIK IN Pekanbaru

**ARSIPKULIAH** adalah aplikasi web pengarsipan digital tugas, laporan praktikum, makalah, presentasi, dan proyek akademik khusus bagi mahasiswa serta Administrator **STMIK IN Pekanbaru**. Aplikasi ini dibangun menggunakan arsitektur **Modular Monolith** (Laravel MVC + Service Layer + Policy) dengan fokus pada keamanan penyimpanan (*private storage*), isolasi privasi per akun, transparansi kuota berbasis *bytes*, serta antarmuka minimalis dua kolom yang responsif di desktop maupun smartphone.

---

## Fitur Utama

### Sisi Mahasiswa (`role: student`, status `active`)
- **Registrasi & Verifikasi KTM:** Pendaftaran akun dengan NIM unik dan unggah foto KTM (disimpan di *private storage* terpisah dan **tidak memotong kuota arsip**). Login mendukung Email maupun NIM dengan *rate limiting*.
- **Manajemen Arsip (1 Arsip = 1 File):** Unggah arsip (maks. 25 MB/file secara default, validasi ekstensi + MIME *magic bytes*), metadata terstruktur (Kategori, Master Mata Kuliah atau input manual "Lainnya", Semester, Tahun Akademik), edit metadata, dan ganti file fisik dengan perhitungan selisih kuota (*delta*) atomik.
- **Kontrol Privasi & Share Link (`UUID`):** Setiap arsip dapat diatur **Privat** atau **Publik** (khusus sesama mahasiswa aktif yang login) dengan opsi izin unduh publik dan tautan berbagi berbasis `UUID` (*intended redirect* setelah login). Mengubah arsip ke Privat seketika mencabut akses Katalog Publik, Favorit orang lain, dan Share Link.
- **Manajemen Kuota & Detail Storage:** Kuota default **500 MB** (`524.288.000 bytes`) dengan proteksi `DB::transaction()` + `lockForUpdate()`, rincian pemakaian per kategori, porsi Sampah, serta 5 file terbesar.
- **Sampah (Trash) & Pemulihan:** Hapus sementara ke Trash (retensi 30 hari, kuota belum berkurang), Restore, Hapus Permanen (file fisik langsung dihapus dan kuota langsung berkurang), serta pembersihan otomatis harian via Laravel Scheduler (`arsip:purge-trash`).
- **Katalog Publik, Favorit, & Pelaporan:** Jelajah arsip publik lintas prodi dengan pencarian, filter, dan pengurutan; tandai Favorit; serta laporkan arsip bermasalah (`under_review` mengunci mutasi pemilik sampai moderasi selesai).
- **Pengaturan Profil & Riwayat Aktivitas:** Pembaruan nama, foto profil (disimpan privat), dan kata sandi tanpa mengizinkan perubahan NIM/status akun secara mandiri.

### Sisi Administrator (`role: admin`)
- **Dashboard Operasional:** 4 ringkasan KPI (Menunggu Verifikasi, Mahasiswa Aktif, Total Storage Terpakai, Laporan Menunggu) serta 2 tabel cepat antrean terbaru.
- **Verifikasi Mahasiswa:** Pratinjau foto KTM aman dari *private storage* (`nosniff`), setujui akun (otomatis menginisialisasi kuota awal), atau tolak dengan catatan alasan agar mahasiswa dapat mengajukan perbaikan.
- **Manajemen Mahasiswa & Kuota:** Pencarian/filter mahasiswa, aktifkan/nonaktifkan akun (otomatis memblokir login dan menyembunyikan arsip publiknya), serta penyesuaian kuota per akun **tanpa pernah menghapus arsip lama** saat kuota diturunkan. Admin hanya melihat statistik agregat dan tidak memiliki akses otomatis ke arsip Privat mahasiswa.
- **Master Data:** CRUD dan toggle aktif/nonaktif untuk **Kategori Arsip**, **Mata Kuliah**, dan **Semester** dengan perlindungan `RESTRICT` yang ramah pengguna jika data masih digunakan arsip (termasuk di Trash).
- **Moderasi Laporan Arsip Publik:** Tinjau laporan, unduh file sementara khusus selama status `under_review`, pilih **Tolak Laporan** (kembali `normal`) atau **Unpublish** (dipaksa `private` + `unpublished` beserta catatan moderasi untuk pemilik).
- **Audit Log & Pengaturan Sistem:** Filter jejak aktivitas sistem (pencarian, aksi, rentang tanggal) dan konfigurasi dinamis kuota default, ukuran file maksimum, masa retensi Trash, serta daftar ekstensi file yang diizinkan (memblokir keras ekstensi eksekusi/skrip berbahaya seperti `.php`, `.html`, `.js`, `.svg`, `.exe`, `.sh`).

---

## Teknologi & Persyaratan Sistem

- **PHP:** 8.3+ (teruji pada PHP 8.4) dengan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `zip`
- **Framework:** Laravel 13.x
- **Database:** MySQL 8.0+ (InnoDB, `utf8mb4_unicode_ci`)
- **Frontend:** Blade, Tailwind CSS v4, Alpine.js, Vite, font `Inter` (*self-hosted*)
- **Tooling:** Composer 2.x, Node.js 20+ & NPM

---

## Panduan Instalasi Lokal

1. **Masuk ke direktori proyek dan instal dependensi PHP & frontend:**
   ```bash
   composer install
   npm install
   ```

2. **Siapkan file `.env` dan kunci aplikasi:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Sesuaikan konfigurasi `.env` lokal Anda:**
   ```env
   APP_NAME=ARSIPKULIAH
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000
   APP_LOCALE=id
   APP_FALLBACK_LOCALE=id
   APP_TIMEZONE=Asia/Jakarta

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=arsipkuliah
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   > **Catatan `php.ini`:** Pastikan `upload_max_filesize` dan `post_max_size` minimal `32M` (disarankan ≥ `36M`) agar unggahan file 25 MB berjalan lancar.

4. **Buat database MySQL `arsipkuliah`, lalu jalankan migrasi & seeder awal:**
   ```bash
   php artisan migrate --seed
   ```
   > **Penting:** Jangan menjalankan `php artisan storage:link` untuk folder arsip/KTM/avatar. Seluruh file sensitif tersimpan aman di `storage/app/private/{archives,ktm,avatars}`.

5. **Kompilasi aset frontend dan jalankan server lokal:**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

---

## Akun Default & Data Demo Opsional

### Akun Administrator Default (Otomatis dari `DatabaseSeeder`)
| Peran | Email | Password |
| :--- | :--- | :--- |
| Administrator | `admin@arsipkuliah.test` | `password` |

> Segera ubah kata sandi akun Administrator default sebelum aplikasi digunakan di lingkungan produksi.

### Menjalankan `DemoSeeder` Opsional (Kebutuhan Presentasi / Sidang)
`DemoSeeder` **tidak** dipanggil di dalam `DatabaseSeeder` agar `php artisan migrate:fresh --seed` selalu menghasilkan database bersih untuk produksi. Untuk mengisi data contoh STMIK IN Pekanbaru (2 mahasiswa `active`, 1 mahasiswa `pending`, 5 arsip valid Privat & Publik beserta file fisik di *private storage*, dan 1 favorit), jalankan:

```bash
php artisan db:seed --class=DemoSeeder
```

Akun contoh yang dibuat oleh `DemoSeeder` (seluruhnya menggunakan password `password`):
| Nama | Email | NIM | Status |
| :--- | :--- | :--- | :--- |
| Alya Putri Ramadhan | `alya.mahasiswa@arsipkuliah.test` | `2401001` | `active` (Kuota 500 MB) |
| Dimas Pratama | `dimas.mahasiswa@arsipkuliah.test` | `2401002` | `active` (Kuota 500 MB) |
| Nadia Salsabila | `nadia.pending@arsipkuliah.test` | `2401003` | `pending` (Menunggu Verifikasi) |

`DemoSeeder` bersifat **idempoten** (aman dijalankan ulang tanpa menggandakan data atau menggelembungkan nilai kuota). Untuk mengembalikan database ke kondisi bersih, bersihkan file sementara di `storage/app/private/{archives,ktm,avatars}` lalu jalankan `php artisan migrate:fresh --seed`.

---

## Pengujian Otomatis & Standar Kode

Jalankan seluruh suite pengujian Feature & Authorization (menggunakan SQLite in-memory dan `Storage::fake('local')` sehingga tidak mengganggu database lokal):

```bash
php artisan test --testdox
```

Periksa kepatuhan standar penulisan kode Laravel (PSR-12 / Pint):

```bash
php vendor/bin/pint --test
```

Jalankan perintah pembersihan Sampah kedaluwarsa (> 30 hari) secara manual bila diperlukan:

```bash
php artisan arsip:purge-trash
```

---

## Dokumentasi Lanjutan

- **[DEPLOYMENT_AND_BACKUP.md](DEPLOYMENT_AND_BACKUP.md):** Checklist deployment produksi, konfigurasi Cron Scheduler, serta SOP Backup & Recovery database MySQL + *private storage*.
- **Dokumen Blueprint Proyek:** `prd.md`, `ERD & DATABASE DESIGN.md`, `SYSTEM ARCHITECTURE.md`, dan `DESIGN.md`.
