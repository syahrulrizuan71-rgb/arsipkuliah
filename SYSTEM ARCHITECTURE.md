# SYSTEM ARCHITECTURE — ARSIPKULIAH

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | ARSIPKULIAH |
| **Versi Dokumen** | 1.0 (Final — Disetujui) |
| **Tanggal** | 30 November 2026 |
| **Pola Arsitektur** | Modular Monolith (MVC + Service Layer + Policy + Form Request) |
| **Basis Rancangan** | `prd.md` & `ERD & DATABASE DESIGN.md` |
| **Status** | Siap Implementasi |

---

## 1. Tech Stack & Lingkungan Pengembangan (`D13`)

| Komponen | Standar yang Dipilih | Keterangan |
| :--- | :--- | :--- |
| **Framework Backend** | **Laravel 13.x** *(terpasang 13.44.1)* | Menggunakan struktur Laravel modern (`bootstrap/app.php` untuk middleware & exception, `routes/console.php` untuk scheduler). |
| **Bahasa Pemrograman** | **PHP 8.4** *(min. PHP 8.3)* | Terpasang PHP 8.4.27 di Laragon. |
| **Database** | **MySQL 8.4** (InnoDB) | Engine InnoDB wajib aktif untuk mendukung `DB::transaction()` dan `lockForUpdate()`. |
| **Frontend Rendering** | **Laravel Blade** | Server-side rendering; cepat, simpel, dan aman dengan proteksi XSS bawaan (`{{ }}`). |
| **Styling CSS** | **Tailwind CSS v4** (via Vite) | Utility-first CSS untuk tampilan minimalis, bersih, dan responsif. |
| **Interaktivitas JS** | **Alpine.js** (via Vite) | Cukup untuk interaksi ringan (sidebar drawer HP, modal upload, slide-over detail arsip, tombol salin link). |
| **Testing** | **PHPUnit / Pest** (bawaan Laravel) | Untuk pengujian otomatis hak akses, privasi, dan konsistensi kuota (`AC-24`). |
| **Hosting Produksi (`D14`)** | **TBD** | Akan ditentukan sebelum Phase 8 (Release). |

---

## 2. Pola Arsitektur & Pembagian Tanggung Jawab

ARSIPKULIAH menggunakan pendekatan **Modular Monolith** dengan pemisahan lapisan (*Separation of Concerns*) agar kode tetap bersih dan mudah dipelihara:

~~~text
HTTP Request (Browser)
   │
   ▼
[1. Middleware]      ──► Cek apakah sudah login, role (student/admin), dan status akun (active)
   │
   ▼
[2. Form Request]    ──► Validasi input form, ukuran file (<= 25 MB), ekstensi & MIME type
   │
   ▼
[3. Controller]      ──► Cek izin lewat Policy, panggil Service, lalu kembalikan View / Redirect / Download
   │
   ├──► [4. Policy]  ──► Cek kepemilikan arsip, status publik/privat, izin download, status moderasi
   │
   └──► [5. Service] ──► Jalankan logika bisnis (Transaksi DB, lock kuota, simpan/hapus file fisik, catat Activity Log)
            │
            ├──► [6. Model (Eloquent)] ──► Baca/tulis data MySQL
            └──► [7. Private Storage]  ──► Baca/tulis file fisik di luar folder public/
~~~

### Aturan Disiplin Kode
* **Controller harus tipis (*Thin Controller*):** Dilarang menulis perhitungan kuota, pemindahan file, atau query rumit langsung di Controller.
* **Service memegang logika inti:** Setiap aksi yang menyentuh lebih dari 1 tabel atau menyentuh file fisik wajib masuk Service.
* **Policy adalah satu-satunya penentu hak akses objek:** Pengecekan apakah user boleh melihat/mengedit/mengunduh arsip wajib lewat `ArchivePolicy`, bukan hanya menyembunyikan tombol di Blade.
* **Enum untuk nilai status tetap:** Nilai seperti `role`, `status`, `visibility`, `moderation_status`, dan `report_status` wajib dikelola lewat PHP Backed Enums agar terhindar dari salah ketik (*typo*).

---

## 3. Struktur Folder Laravel (Konseptual)

~~~text
arsipkuliah/
├── app/
│   ├── Enums/                              # Daftar status tetap (Type-safe)
│   │   ├── UserRole.php                    # student, admin
│   │   ├── UserStatus.php                  # pending, active, rejected, inactive
│   │   ├── ArchiveVisibility.php           # private, public
│   │   ├── ModerationStatus.php            # normal, under_review, unpublished
│   │   └── ReportStatus.php                # pending, dismissed, action_taken
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                       # Login, Register (dengan KTM), Logout, VerificationStatus
│   │   │   ├── Student/                    # Dashboard, Archive, PublicCatalog, Favorite, Trash, Storage, Profile, ActivityLog, Report
│   │   │   └── Admin/                      # Dashboard, StudentVerification, StudentManagement, Quota, Category, Subject, Semester, ReportModeration, AuditLog, Setting
│   │   ├── Middleware/
│   │   │   ├── EnsureUserIsActive.php      # Blokir akun pending/rejected/inactive dari fitur utama
│   │   │   └── EnsureUserHasRole.php       # Batasi rute khusus student atau admin
│   │   └── Requests/
│   │       ├── Auth/                       # RegisterRequest, LoginRequest
│   │       ├── Student/                    # StoreArchiveRequest, UpdateArchiveRequest, ReplaceArchiveFileRequest, StoreReportRequest
│   │       └── Admin/                      # VerifyStudentRequest, UpdateQuotaRequest, ModerateReportRequest, MasterDataRequests
│   ├── Models/                             # User, StudentProfile, StorageQuota, Category, Subject, Semester, Archive, Favorite, Report, ActivityLog, SystemSetting
│   ├── Policies/
│   │   └── ArchivePolicy.php               # Aturan view, update, delete, restore, forceDelete, download, report
│   └── Services/
│       ├── ArchiveService.php              # Upload, update metadata, ganti file, soft delete, restore, permanent delete
│       ├── StorageQuotaService.php         # Validasi kuota, lockForUpdate, tambah/kurangi used_bytes, kalkulasi persentase
│       ├── FileStorageService.php          # Simpan/hapus/stream file fisik di private storage dengan nama UUID
│       ├── VerificationService.php         # Proses approve/reject mahasiswa + inisialisasi kuota awal
│       ├── ModerationService.php           # Proses pelaporan (set under_review) & tindakan Admin (dismiss/unpublish)
│       └── ActivityLogService.php          # Pencatatan log aktivitas mahasiswa & audit log sistem
├── bootstrap/
│   └── app.php                             # Pendaftaran alias middleware & konfigurasi routing
├── config/
│   └── filesystems.php                     # Konfigurasi private disk (local -> storage/app/private)
├── routes/
│   ├── web.php                             # Pengelompokan rute Guest, Student, dan Admin
│   └── console.php                         # Jadwal otomatis pembersihan Trash > 30 hari
├── resources/views/
│   ├── layouts/                            # app.blade.php (2 kolom Student), admin.blade.php, guest.blade.php
│   ├── components/                         # Komponen UI reusable (sidebar, quota-widget, archive-card, modal, badge)
│   ├── auth/                               # Login, Register, Pending/Rejected Notice
│   ├── student/                            # Dashboard, Archives, PublicCatalog, Favorites, Trash, Storage, Profile
│   └── admin/                              # Dashboard, Students, Verification, MasterData, Reports, AuditLogs, Settings
└── storage/
    └── app/
        └── private/                        # WAJIB di luar folder public/
            ├── ktm/                        # Foto KTM pendaftaran (tidak dihitung ke kuota)
            └── archives/                   # File arsip mahasiswa: archives/{user_id}/{year}/{uuid}.{ext}
~~~

---

## 4. Arsitektur Routing & Perlindungan Akses

Seluruh rute dikelompokkan berdasarkan middleware agar tidak ada celah akses tidak sengaja:

| Kelompok Rute | Prefix URL | Middleware Wajib | Cakupan Utama |
| :--- | :--- | :--- | :--- |
| **Publik / Tamu** | `/` | `web`, `guest` *(untuk login/register)* | Landing ringkas, Login, Register mahasiswa. |
| **Status Verifikasi** | `/verification-notice` | `web`, `auth` | Halaman informasi bagi akun `pending` atau `rejected` (termasuk fitur unggah ulang KTM jika ditolak). |
| **Area Mahasiswa** | `/dashboard`, `/archives`, `/public-archives`, `/favorites`, `/trash`, `/storage`, `/settings` | `web`, `auth`, `role:student`, `active` | Seluruh fitur utama mahasiswa. |
| **Area Administrator** | `/admin/*` | `web`, `auth`, `role:admin`, `active` | Dashboard admin, verifikasi mahasiswa + lihat KTM, kuota, master data, moderasi laporan, audit log, pengaturan sistem. |

### Aturan Route Model Binding (Anti-IDOR)
* Model `Archive` menggunakan kolom **`uuid`** sebagai kunci rute (`getRouteKeyName()` mengembalikan `'uuid'`).
* Contoh URL aman:
  * Detail & Share Link: `/archives/{archive:uuid}`
  * Unduh Aman: `/archives/{archive:uuid}/download`
* Jika pengguna tanpa login membuka tautan Share Link (`/archives/{uuid}`), middleware `auth` otomatis mengalihkan ke halaman login, lalu mengembalikan ke tautan tersebut setelah login berhasil dan statusnya terverifikasi `active`.

---

## 5. Alur Teknis Kritis (Core Workflows)

### 5.1 Alur Upload Arsip Baru (Anti-Race Condition & Anti-Orphan File)
Urutan eksekusi di dalam `ArchiveService::create()`:
1. **Validasi Awal (`StoreArchiveRequest`):** Cek metadata wajib, minimal `subject_id` atau `custom_subject_name` terisi, ukuran file `<= max_file_size_bytes` (25 MB), ekstensi termasuk daftar izin, dan MIME type sesuai isi file asli.
2. **Simpan Sementara ke Private Storage:** Generate `uuid` baru, buat nama file aman (`{uuid}.{ext}`), simpan file ke disk `local` di path `archives/{user_id}/{Y}/`. Catat `$storedPath`.
3. **Mulai Transaksi Database (`DB::transaction()`):**
   * Kunci baris kuota pemilik dengan `StorageQuota::where('user_id', $user->id)->lockForUpdate()->firstOrFail()`.
   * Hitung ulang: jika `($quota->used_bytes + $fileSize) > $quota->quota_bytes`, lempar pengecualian `QuotaExceededException`.
   * Simpan baris baru di tabel `archives`.
   * Tambahkan `used_bytes` pada tabel `storage_quotas`.
   * Catat log `archive.uploaded` ke tabel `activity_logs`.
4. **Penanganan Kegagalan (`catch`):** Jika langkah 3 gagal karena alasan apa pun (kuota penuh saat upload bersamaan, error DB, dll.), jalankan `FileStorageService::delete($storedPath)` agar tidak pernah meninggalkan file yatim di server, lalu kembalikan pesan error yang ramah ke pengguna.

### 5.2 Alur Ganti File (`FR-12`)
Urutan eksekusi di dalam `ArchiveService::replaceFile()`:
1. Cek `ArchivePolicy::update()` (wajib pemilik dan `moderation_status !== 'under_review'`).
2. Simpan file baru ke private storage (`$newPath`).
3. Di dalam `DB::transaction()` + `lockForUpdate()` pada `storage_quotas`:
   * Hitung selisih: `$delta = $newFileSize - $oldFileSize`.
   * Jika `$delta > 0` dan `($quota->used_bytes + $delta) > $quota->quota_bytes`, batalkan transaksi dan hapus `$newPath`.
   * Perbarui kolom file di `archives` dan perbarui `used_bytes` di `storage_quotas`.
   * Catat log `archive.file_replaced`.
4. **Setelah transaksi commit sukses**, barulah hapus file lama (`$oldPath`) dari private storage.

### 5.3 Alur Download File Aman (`FR-13`)
1. Permintaan masuk ke `GET /archives/{archive:uuid}/download`.
2. Middleware memastikan user login dan berstatus `active`.
3. `ArchivePolicy::download($user, $archive)` memeriksa:
   * Jika `$user->id === $archive->user_id` -> **Izinkan** (kecuali jika tidak ada file fisik).
   * Jika bukan pemilik, periksa apakah:
     * `$archive->deleted_at === null` (bukan di Trash), DAN
     * `$archive->visibility === 'public'`, DAN
     * `$archive->moderation_status !== 'unpublished'`, DAN
     * Pemilik arsip berstatus `active`, DAN
     * `$archive->allow_download === true` (atau `$user` adalah Admin dan arsip berstatus `under_review`).
   * Jika tidak terpenuhi -> kembalikan **HTTP 403 Forbidden** (atau **404 Not Found** untuk arsip privat agar tidak membocorkan keberadaan arsip).
4. Jika diizinkan, kirim file menggunakan `Storage::disk('local')->download($archive->file_path, $archive->original_filename, ['X-Content-Type-Options' => 'nosniff'])` agar browser wajib mengunduh file.

### 5.4 Alur Melihat Foto KTM (Khusus Administrator)
* Foto KTM disimpan di disk `local` pada path `ktm/{user_id}/`.
* Tidak ada tautan publik. Admin melihat foto KTM melalui rute khusus `GET /admin/students/{studentProfile}/ktm` yang dilindungi middleware `role:admin` dan menyajikan gambar lewat streaming backend (`Storage::disk('local')->response(...)`).

### 5.5 Alur Pelaporan & Moderasi (`D06`)
1. **Pelaporan (`ModerationService::submitReport()`):**
   * Mahasiswa hanya bisa melaporkan arsip Publik milik orang lain dan tidak bisa mengirim laporan ganda yang masih `pending` untuk arsip yang sama.
   * Saat laporan tersimpan, status `archives.moderation_status` otomatis berubah menjadi **`under_review`**.
   * `ArchivePolicy` otomatis memblokir pemilik untuk mengubah `visibility` ke Privat atau melakukan `forceDelete` selama status `under_review`.
2. **Keputusan Admin (`ModerationService::resolveReport()`):**
   * **Opsi A — Tolak Laporan (`dismissed`):** Jika tidak ada laporan `pending` lain pada arsip tersebut, `moderation_status` dikembalikan ke `normal`.
   * **Opsi B — Unpublish (`action_taken`):** `archives.visibility` diubah menjadi `private`, `archives.moderation_status` diubah menjadi `unpublished`, `moderation_note` diisi alasan Admin, dan log audit dicatat.

### 5.6 Alur Trash & Pembersihan Otomatis 30 Hari (`D05`)
* **Hapus Sementara:** Mengisi `archives.deleted_at = now()`. File fisik tetap ada dan `used_bytes` **tidak berkurang**.
* **Restore:** Mengosongkan `archives.deleted_at = null`.
* **Permanent Delete:** Di dalam `DB::transaction()` + `lockForUpdate()`, hapus baris arsip (`forceDelete()`), kurangi `storage_quotas.used_bytes` (dijaga tidak pernah kurang dari 0), catat log, lalu hapus file fisik setelah transaksi commit.
* **Jadwal Otomatis (`routes/console.php`):** Artisan Command (`arsip:purge-trash`) dijadwalkan harian untuk mencari arsip dengan `deleted_at <= now()->subDays(trash_retention_days)` dan menjalankannya melalui `ArchiveService::permanentDelete()`.

---

## 6. Strategi Keamanan (Security Architecture)

| Lapisan Keamanan | Implementasi di Laravel |
| :--- | :--- |
| **Autentikasi & Sesi** | Password hashing `bcrypt`/`argon2`, regenerasi session ID saat login/logout (`$request->session()->regenerate()`). |
| **Proteksi Serangan Form** | CSRF protection aktif di seluruh form mutasi (`@csrf`), proteksi XSS otomatis lewat Blade escaping `{{ }}`. |
| **Rate Limiting** | Batasi percobaan login (5x/menit per email+IP), registrasi, dan upload/pelaporan. |
| **Validasi File Ketat** | Cek ganda: ekstensi file (whitelist) + deteksi MIME type asli dari konten file, ukuran file maksimal 25 MB, nama asli disanitasi saat header download. |
| **Isolasi Private Storage** | Tidak pernah menjalankan `storage:link` untuk folder arsip atau KTM. Folder `storage/app/private` berada di luar webroot `public/`. |
| **Otorisasi & Anti-IDOR** | Semua aksi objek memakai `ArchivePolicy` + rute berbasis `UUID`. |
| **SQL Injection** | Seluruh query memakai Eloquent ORM dan *parameter binding*. |
| **Audit Trail** | Setiap aksi sensitif (login, verifikasi akun, ubah kuota, moderasi laporan, hapus permanen) dicatat di `activity_logs`. |

---

## 7. Strategi Pengujian (Testing Plan — Memenuhi `AC-24`)

Pengujian otomatis menggunakan database uji terpisah dan `Storage::fake('local')`:

1. **Authentication & Verification Tests (`AC-01` – `AC-04`):** Registrasi NIM + KTM, blokir akses akun `pending`/`rejected`/`inactive`, alur approve/reject Admin, pastikan foto KTM tidak mengubah `used_bytes`.
2. **Authorization & Privacy Tests (`AC-08` – `AC-13`):** Pemilik vs mahasiswa lain vs tamu pada arsip Privat & Publik, izin download aktif vs nonaktif, perubahan Publik -> Privat langsung memutus Share Link & menyembunyikan dari Favorit orang lain.
3. **Storage & Quota Consistency Tests (`AC-14` – `AC-17`):** Tolak upload > 25 MB, tolak ekstensi terlarang (`.php`, `.exe`, `.html`), tolak jika kuota habis, uji selisih Ganti File, uji rollback saat DB gagal, uji Trash vs Permanent Delete.
4. **Moderation & Admin Tests (`AC-20` – `AC-22`):** Kunci status `under_review` saat dilaporkan, Admin bisa `Unpublish` tapi tetap ditolak jika mencoba mengakses arsip Privat yang tidak dilaporkan, pengaturan kuota dan master data.

---

## 8. Hal yang Masih TBD di Lapisan Infrastruktur

* **`D14` Hosting & Kapasitas Server:** Belum dikunci. Pada tahap pengembangan lokal (Phase 1–7), proyek berjalan di lingkungan lokal (Laragon + MySQL 8.4). Kebutuhan VPS atau Shared Hosting (kapasitas disk, cron job untuk `schedule:run`, batas `upload_max_filesize` & `post_max_size`) akan dikonfirmasi menjelang Phase 8.