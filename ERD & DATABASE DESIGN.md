# ERD & DATABASE DESIGN — ARSIPKULIAH

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | ARSIPKULIAH |
| **Versi Dokumen** | 1.0 (Final — Disetujui) |
| **Tanggal** | 30 November 2026 |
| **DBMS** | MySQL (InnoDB Engine, Charset `utf8mb4`, Collation `utf8mb4_unicode_ci`) |
| **Basis Rancangan** | PRD 1.0 Final (`prd.md`) |
| **Status** | Siap Implementasi Phase 2A |

---

## 1. Ringkasan Tabel Final (11 Tabel)

| No | Nama Tabel | Fungsi Utama |
| :--- | :--- | :--- |
| 1 | `users` | Data autentikasi akun (Mahasiswa & Administrator), peran, dan status akun. |
| 2 | `student_profiles` | Data akademik khusus mahasiswa (NIM, Prodi, Angkatan) dan berkas verifikasi KTM. |
| 3 | `storage_quotas` | Batas kapasitas dan total pemakaian penyimpanan (dalam `bytes`) per mahasiswa. |
| 4 | `categories` | Master kategori arsip datar 1-level yang dikelola Admin. |
| 5 | `subjects` | Master mata kuliah STMIK IN Pekanbaru yang dikelola Admin. |
| 6 | `semesters` | Master daftar semester akademik (Semester 1–8, Semester Pendek). |
| 7 | `archives` | Data utama arsip akademik beserta metadata file fisik (pola 1 Arsip = 1 File). |
| 8 | `favorites` | Daftar arsip yang ditandai favorit oleh mahasiswa. |
| 9 | `reports` | Laporan mahasiswa atas arsip publik yang diduga melanggar aturan beserta hasil moderasi Admin. |
| 10 | `activity_logs` | Catatan riwayat aktivitas mahasiswa dan audit log operasional sistem. |
| 11 | `system_settings` | Konfigurasi global sistem (kuota default, batas ukuran file, masa retensi Trash). |

*(Catatan: Total terdapat **11 tabel inti** aplikasi. Tabel bawaan sistem Laravel seperti `sessions`, `cache`, `jobs`, dan `password_reset_tokens` mengikuti standar framework pada Phase 1.)*

### Penyesuaian dari Kandidat Awal Handover
* **Penghapusan `archive_files`:** Digabung langsung ke `archives` karena v1.0 mengunci aturan **1 Arsip = 1 File**.
* **Penghapusan `share_links`:** Fitur *Salin Link* menggunakan kolom `archives.uuid` secara langsung dengan validasi login & privasi di backend.
* **Penambahan `system_settings`:** Mendukung `FR-29` dan pengaturan konfigurasi oleh Admin secara dinamis.

---

## 2. Conceptual ERD (Relasi Antar Entitas)

Hubungan bisnis antar data pada ARSIPKULIAH adalah sebagai berikut:

* **1 `users` (Mahasiswa) memiliki 1 `student_profiles`** *(One-to-One)*. Akun Administrator tidak memiliki baris di `student_profiles`.
* **1 `users` (Mahasiswa) memiliki 1 `storage_quotas`** *(One-to-One)*.
* **1 `users` (Admin) dapat memverifikasi banyak `student_profiles`** *(One-to-Many)*.
* **1 `users` (Mahasiswa) dapat memiliki banyak `archives`** *(One-to-Many)*.
* **1 `categories` dapat digunakan oleh banyak `archives`** *(One-to-Many)*.
* **1 `subjects` dapat digunakan oleh banyak `archives`** *(One-to-Many, opsional jika mahasiswa memilih opsi manual "Lainnya")*.
* **1 `semesters` dapat digunakan oleh banyak `archives`** *(One-to-Many)*.
* **Banyak `users` dapat memfavoritkan banyak `archives`** *(Many-to-Many, dijembatani tabel `favorites`)*.
* **1 `archives` dapat memiliki banyak `reports`** *(One-to-Many)*, dan setiap `reports` dibuat oleh 1 `users` (pelapor) serta ditangani oleh 1 `users` (Admin).
* **1 `users` dapat menghasilkan banyak `activity_logs`** *(One-to-Many)*.
* **1 `users` (Admin) dapat memperbarui banyak `system_settings`** *(One-to-Many)*.

---

## 3. Logical ERD Diagram (Mermaid)

~~~mermaid
erDiagram
    users ||--o| student_profiles : "memiliki profil"
    users ||--o| storage_quotas : "memiliki kuota"
    users ||--o{ archives : "memiliki arsip"
    users ||--o{ favorites : "menandai"
    users ||--o{ reports : "melaporkan"
    users ||--o{ activity_logs : "melakukan"
    users ||--o{ system_settings : "mengubah"

    categories ||--o{ archives : "mengelompokkan"
    subjects ||--o{ archives : "mengkategorikan MK"
    semesters ||--o{ archives : "menentukan semester"

    archives ||--o{ favorites : "difavoritkan"
    archives ||--o{ reports : "dilaporkan"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        varchar role
        varchar status
        varchar avatar_path
        timestamp created_at
    }

    student_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar nim UK
        varchar study_program
        smallint cohort_year
        varchar ktm_path
        text verification_note
        bigint verified_by FK
        timestamp verified_at
    }

    storage_quotas {
        bigint id PK
        bigint user_id FK,UK
        bigint quota_bytes
        bigint used_bytes
        timestamp updated_at
    }

    categories {
        bigint id PK
        varchar name UK
        varchar slug UK
        varchar icon
        tinyint sort_order
        boolean is_active
    }

    subjects {
        bigint id PK
        varchar code UK
        varchar name
        varchar study_program
        boolean is_active
    }

    semesters {
        bigint id PK
        varchar name UK
        tinyint order_number
        boolean is_active
    }

    archives {
        bigint id PK
        char uuid UK
        bigint user_id FK
        bigint category_id FK
        bigint subject_id FK
        varchar custom_subject_name
        bigint semester_id FK
        varchar academic_year
        varchar title
        text description
        varchar visibility
        boolean allow_download
        varchar moderation_status
        text moderation_note
        varchar original_filename
        varchar stored_filename
        varchar storage_disk
        varchar file_path
        varchar mime_type
        varchar extension
        bigint file_size_bytes
        int download_count
        timestamp deleted_at
    }

    favorites {
        bigint id PK
        bigint user_id FK
        bigint archive_id FK
        timestamp created_at
    }

    reports {
        bigint id PK
        bigint archive_id FK
        bigint reporter_id FK
        varchar reason_category
        text description
        varchar status
        bigint handled_by FK
        text admin_note
        timestamp handled_at
    }

    activity_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar subject_type
        bigint subject_id
        varchar description
        json metadata
        varchar ip_address
        varchar user_agent
        timestamp created_at
    }

    system_settings {
        bigint id PK
        varchar setting_key UK
        varchar setting_value
        varchar value_type
        varchar description
        bigint updated_by FK
    }
~~~

---

## 4. Physical Database Design (Detail Kolom & Tipe Data MySQL)

> **Catatan Istilah:**
> * `PK` = Primary Key (kunci utama unik tiap baris).
> * `FK` = Foreign Key (penghubung ke tabel lain).
> * `UK` = Unique Key (nilai tidak boleh kembar).
> * `UNSIGNED` = Angka tidak boleh negatif (cocok untuk ID dan ukuran file `bytes`).

### 4.1 Tabel `users`
Menyimpan kredensial dan status semua pengguna (Mahasiswa & Admin).

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID internal user |
| `name` | `VARCHAR(150)` | Tidak | - | - | Nama lengkap pengguna |
| `email` | `VARCHAR(150)` | Tidak | - | `UK` | Email unik untuk login |
| `password` | `VARCHAR(255)` | Tidak | - | - | Password ter-hash (bcrypt/argon2) |
| `role` | `VARCHAR(20)` | Tidak | `'student'` | `INDEX` | Nilai: `student`, `admin` |
| `status` | `VARCHAR(20)` | Tidak | `'pending'` | `INDEX` | Nilai: `pending`, `active`, `rejected`, `inactive` |
| `avatar_path` | `VARCHAR(255)` | Ya | `NULL` | - | Lokasi foto profil opsional |
| `remember_token` | `VARCHAR(100)` | Ya | `NULL` | - | Token "Ingat Saya" bawaan Laravel |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu pendaftaran |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu pembaruan terakhir |

### 4.2 Tabel `student_profiles`
Menyimpan identitas akademik dan bukti verifikasi KTM khusus mahasiswa STMIK IN Pekanbaru.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID profil |
| `user_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users.id`, `UK` | Relasi 1-ke-1 dengan `users` |
| `nim` | `VARCHAR(30)` | Tidak | - | `UK` | Nomor Induk Mahasiswa (bisa dipakai login) |
| `study_program` | `VARCHAR(100)` | Tidak | - | `INDEX` | Program Studi (misal: Teknik Informatika, Sistem Informasi) |
| `cohort_year` | `SMALLINT UNSIGNED` | Tidak | - | - | Tahun angkatan (misal: `2024`, `2025`) |
| `ktm_path` | `VARCHAR(500)` | Tidak | - | - | Lokasi file foto KTM di *private storage* (tidak potong kuota) |
| `verification_note` | `TEXT` | Ya | `NULL` | - | Alasan penolakan atau catatan Admin saat verifikasi |
| `verified_by` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users.id` | ID Admin yang melakukan verifikasi |
| `verified_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu persetujuan/penolakan |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.3 Tabel `storage_quotas`
Menyimpan kuota dan pemakaian penyimpanan tiap mahasiswa dalam satuan **`bytes`** agar akurat tanpa pembulatan.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID data kuota |
| `user_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users.id`, `UK` | Relasi 1-ke-1 dengan mahasiswa |
| `quota_bytes` | `BIGINT UNSIGNED` | Tidak | `524288000` | - | Batas kuota akun (default 500 MB = 524.288.000 bytes) |
| `used_bytes` | `BIGINT UNSIGNED` | Tidak | `0` | - | Total terpakai (arsip aktif + arsip di Trash) |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.4 Tabel `categories`
Master kategori arsip datar (1 level) yang tampil seperti kartu folder di Dashboard.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID kategori |
| `name` | `VARCHAR(100)` | Tidak | - | `UK` | Nama kategori (misal: Makalah, Project / Source Code) |
| `slug` | `VARCHAR(120)` | Tidak | - | `UK` | Versi URL rapi (misal: `project-source-code`) |
| `icon` | `VARCHAR(50)` | Ya | `'folder'` | - | Nama ikon untuk kartu kategori di UI |
| `sort_order` | `TINYINT UNSIGNED` | Tidak | `0` | - | Urutan tampil kategori |
| `is_active` | `BOOLEAN` | Tidak | `1` | `INDEX` | `1` = aktif dipilih saat upload, `0` = nonaktif |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.5 Tabel `subjects`
Master mata kuliah yang dikelola Admin.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID mata kuliah |
| `code` | `VARCHAR(30)` | Ya | `NULL` | `UK` | Kode MK kampus (opsional, misal: `IF301`) |
| `name` | `VARCHAR(150)` | Tidak | - | `INDEX` | Nama mata kuliah (misal: Pemrograman Web) |
| `study_program` | `VARCHAR(100)` | Ya | `NULL` | - | Prodi terkait (opsional, `NULL` = mata kuliah umum) |
| `is_active` | `BOOLEAN` | Tidak | `1` | `INDEX` | `1` = tampil di dropdown, `0` = diarsipkan |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.6 Tabel `semesters`
Master daftar semester akademik.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID semester |
| `name` | `VARCHAR(50)` | Tidak | - | `UK` | Contoh: `Semester 1` s.d. `Semester 8`, `Semester Pendek` |
| `order_number` | `TINYINT UNSIGNED` | Tidak | `1` | - | Urutan tampil di dropdown |
| `is_active` | `BOOLEAN` | Tidak | `1` | - | Status aktif |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.7 Tabel `archives`
Tabel inti penyimpanan metadata arsip akademik dan informasi file fisik (1 Arsip = 1 File).

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID internal database |
| `uuid` | `CHAR(36)` | Tidak | - | `UK` | ID publik acak untuk URL & Share Link (Anti-IDOR) |
| `user_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users.id` | Pemilik arsip |
| `category_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> categories.id` | Kategori arsip |
| `subject_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> subjects.id` | Master mata kuliah (`NULL` jika pilih "Lainnya") |
| `custom_subject_name` | `VARCHAR(150)` | Ya | `NULL` | - | Diisi jika mahasiswa memilih mata kuliah "Lainnya" |
| `semester_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> semesters.id` | Semester pengambilan mata kuliah |
| `academic_year` | `VARCHAR(20)` | Tidak | - | `INDEX` | Tahun akademik (contoh: `2026/2027`) |
| `title` | `VARCHAR(200)` | Tidak | - | `INDEX` | Judul tugas atau proyek akademik |
| `description` | `TEXT` | Ya | `NULL` | - | Deskripsi singkat arsip |
| `visibility` | `VARCHAR(20)` | Tidak | `'private'` | `INDEX` | Nilai: `private`, `public` |
| `allow_download` | `BOOLEAN` | Tidak | `1` | - | `1` = boleh diunduh di katalog publik, `0` = lihat detail saja |
| `moderation_status` | `VARCHAR(20)` | Tidak | `'normal'` | `INDEX` | Nilai: `normal`, `under_review`, `unpublished` |
| `moderation_note` | `TEXT` | Ya | `NULL` | - | Alasan dari Admin jika arsip di-*Unpublish* |
| `original_filename` | `VARCHAR(255)` | Tidak | - | - | Nama asli file saat diunggah mahasiswa |
| `stored_filename` | `VARCHAR(255)` | Tidak | - | - | Nama acak aman (UUID + ekstensi) di disk |
| `storage_disk` | `VARCHAR(50)` | Tidak | `'local'` | - | Nama disk Laravel Filesystem (private storage) |
| `file_path` | `VARCHAR(500)` | Tidak | - | - | Path relatif file di dalam private storage |
| `mime_type` | `VARCHAR(100)` | Tidak | - | - | MIME type tervalidasi oleh backend |
| `extension` | `VARCHAR(20)` | Tidak | - | - | Ekstensi file huruf kecil (misal: `pdf`, `docx`, `zip`) |
| `file_size_bytes` | `BIGINT UNSIGNED` | Tidak | - | - | Ukuran file fisik dalam satuan `bytes` |
| `download_count` | `INT UNSIGNED` | Tidak | `0` | - | Jumlah unduhan (opsional untuk info ringan) |
| `deleted_at` | `TIMESTAMP` | Ya | `NULL` | `INDEX` | Penanda **Trash** (Soft Delete). `NULL` = aktif |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu upload |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu edit / ganti file terakhir |

> **Aturan Validasi Mata Kuliah:** Salah satu dari `subject_id` ATAU `custom_subject_name` wajib terisi pada saat upload/edit (divalidasi di Form Request Laravel).

### 4.8 Tabel `favorites`
Menyimpan daftar arsip favorit tiap mahasiswa (baik arsip sendiri maupun arsip publik orang lain).

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID favorit |
| `user_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users.id` | Mahasiswa yang memfavoritkan |
| `archive_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> archives.id` | Arsip yang difavoritkan |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu ditandai favorit |

* **Composite Unique Constraint:** `UNIQUE (user_id, archive_id)` agar satu mahasiswa tidak bisa memfavoritkan arsip yang sama dua kali.

### 4.9 Tabel `reports`
Menyimpan laporan pelanggaran atas arsip publik beserta tindak lanjut moderasi Admin.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID laporan |
| `archive_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> archives.id` | Arsip publik yang dilaporkan |
| `reporter_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users.id` | Mahasiswa pelapor (wajib via validasi aplikasi; nullable di DB agar `ON DELETE SET NULL` valid) |
| `reason_category` | `VARCHAR(50)` | Tidak | - | - | Alasan: `spam`, `inappropriate`, `plagiarism`, `wrong_info`, `other` |
| `description` | `TEXT` | Ya | `NULL` | - | Penjelasan tambahan dari pelapor |
| `status` | `VARCHAR(20)` | Tidak | `'pending'` | `INDEX` | Nilai: `pending`, `dismissed`, `action_taken` |
| `handled_by` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users.id` | Admin yang menangani laporan |
| `admin_note` | `TEXT` | Ya | `NULL` | - | Catatan keputusan moderasi Admin |
| `handled_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu penyelesaian moderasi |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu laporan dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

### 4.10 Tabel `activity_logs`
Menyimpan riwayat aktivitas mahasiswa dan audit log keamanan/administrasi.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID log |
| `user_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users.id` | Pelaku aksi (`NULL` jika aksi otomatis sistem, misal auto-clean Trash) |
| `action` | `VARCHAR(80)` | Tidak | - | `INDEX` | Kode aksi (misal: `archive.uploaded`, `archive.visibility_changed`, `user.verified`, `quota.updated`) |
| `subject_type` | `VARCHAR(100)` | Ya | `NULL` | - | Jenis objek terdampak (misal: `Archive`, `User`, `Report`) |
| `subject_id` | `BIGINT UNSIGNED` | Ya | `NULL` | - | ID objek terdampak |
| `description` | `VARCHAR(255)` | Tidak | - | - | Kalimat ringkas yang mudah dibaca manusia |
| `metadata` | `JSON` | Ya | `NULL` | - | Detail tambahan (misal: nilai kuota lama vs baru, status lama vs baru) |
| `ip_address` | `VARCHAR(45)` | Ya | `NULL` | - | Alamat IP pelaku (mendukung IPv4 & IPv6) |
| `user_agent` | `VARCHAR(255)` | Ya | `NULL` | - | Info browser/perangkat |
| `created_at` | `TIMESTAMP` | Tidak | `CURRENT_TIMESTAMP` | `INDEX` | Waktu kejadian (log bersifat *append-only*, tidak diedit) |

### 4.11 Tabel `system_settings`
Menyimpan konfigurasi sistem agar dapat diubah Admin dari halaman Pengaturan.

| Kolom | Tipe Data MySQL | Nullable | Default | Constraint | Keterangan |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Tidak | AUTO_INCREMENT | `PK` | ID setting |
| `setting_key` | `VARCHAR(80)` | Tidak | - | `UK` | Kunci unik (contoh: `default_quota_bytes`, `max_file_size_bytes`, `trash_retention_days`) |
| `setting_value` | `VARCHAR(255)` | Tidak | - | - | Nilai pengaturan |
| `value_type` | `VARCHAR(20)` | Tidak | `'string'` | - | Tipe nilai: `integer`, `string`, `boolean`, `json` |
| `description` | `VARCHAR(255)` | Ya | `NULL` | - | Penjelasan fungsi pengaturan |
| `updated_by` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users.id` | Admin terakhir yang mengubah |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | - |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | - |

---

## 5. Strategi Indexing (Kecepatan Pencarian & Filter)

Agar halaman *Dashboard*, *Arsip Saya*, dan *Katalog Publik* tetap cepat meskipun data arsip sudah mencapai puluhan ribu baris, indeks gabungan (*Composite Index*) berikut wajib diterapkan:

1. **Halaman "Arsip Saya" & Filter Pemilik (`archives`):**
   * `INDEX idx_archives_owner_active (user_id, deleted_at, created_at)` — mempercepat daftar arsip terbaru dan Trash milik satu mahasiswa.
   * `INDEX idx_archives_owner_filters (user_id, category_id, semester_id, deleted_at)` — mempercepat filter kombinasi di *Arsip Saya*.
2. **Halaman "Katalog Arsip Publik" (`archives`):**
   * `INDEX idx_archives_public_catalog (visibility, moderation_status, deleted_at, created_at)` — mempercepat tampilan katalog publik tanpa memindai arsip privat atau arsip di Trash.
3. **Pencarian Judul & Mata Kuliah Manual (`archives`):**
   * `INDEX idx_archives_title (title)` dan `INDEX idx_archives_custom_subject (custom_subject_name)`.
4. **Pembersihan Otomatis Trash 30 Hari (`archives`):**
   * `INDEX idx_archives_deleted_at (deleted_at)` — mempercepat *scheduled job* mencari arsip yang sudah lebih dari 30 hari di Trash.
5. **Dashboard Admin — Antrean Verifikasi & Moderasi:**
   * `INDEX idx_users_role_status (role, status)` pada `users` — mempercepat hitungan dan daftar mahasiswa `pending`.
   * `INDEX idx_reports_status_created (status, created_at)` pada `reports` — mempercepat daftar laporan yang belum ditangani.
6. **Riwayat Aktivitas (`activity_logs`):**
   * `INDEX idx_logs_user_created (user_id, created_at)` — mempercepat tampilan riwayat aktivitas per pengguna.

---

## 6. Aturan Referential Integrity (Perilaku `ON DELETE`)

| Relasi Foreign Key | Aturan `ON DELETE` | Alasan |
| :--- | :--- | :--- |
| `student_profiles.user_id -> users.id` | `CASCADE` | Jika akun user benar-benar dihapus permanen dari sistem, profilnya ikut terhapus. |
| `storage_quotas.user_id -> users.id` | `CASCADE` | Data kuota melekat 1-ke-1 dengan akun user. |
| `student_profiles.verified_by -> users.id` | `SET NULL` | Jika akun Admin lama dihapus, status verifikasi mahasiswa tidak boleh ikut terhapus. |
| `archives.user_id -> users.id` | `RESTRICT` | Mencegah penghapusan akun yang masih punya file fisik di server (wajib lewat proses pembersihan file dulu atau cukup ubah `status = inactive`). |
| `archives.category_id -> categories.id` | `RESTRICT` | Admin tidak boleh menghapus kategori yang masih dipakai arsip mahasiswa (cukup set `is_active = 0`). |
| `archives.subject_id -> subjects.id` | `RESTRICT` | Admin tidak boleh menghapus mata kuliah yang masih dipakai arsip (cukup set `is_active = 0`). |
| `archives.semester_id -> semesters.id` | `RESTRICT` | Semester yang sudah dipakai arsip tidak boleh dihapus. |
| `favorites.user_id -> users.id` | `CASCADE` | Jika user dihapus, daftar favoritnya ikut dibersihkan. |
| `favorites.archive_id -> archives.id` | `CASCADE` | Jika arsip dihapus permanen (*permanent delete*), otomatis hilang dari daftar favorit semua orang. |
| `reports.archive_id -> archives.id` | `CASCADE` | Jika arsip dihapus permanen setelah moderasi, laporan terkait ikut dibersihkan. |
| `reports.reporter_id -> users.id` | `SET NULL` | Riwayat laporan tetap terjaga meski akun pelapor sudah tidak ada. |
| `reports.handled_by -> users.id` | `SET NULL` | Riwayat moderasi tetap terjaga meski akun Admin terkait sudah tidak ada. |
| `activity_logs.user_id -> users.id` | `SET NULL` | Audit log wajib tetap utuh untuk jejak keamanan meski akun terkait sudah tidak aktif. |
| `system_settings.updated_by -> users.id` | `SET NULL` | Pengaturan sistem tetap tersimpan meski akun Admin pengubah sudah dihapus. |

---

## 7. Validasi Normalisasi & Konsistensi Data

### Kepatuhan Normalisasi (1NF – 3NF)
* **1NF (Atomik):** Setiap kolom hanya menyimpan satu nilai tunggal.
* **2NF (Ketergantungan Penuh):** Semua atribut non-kunci bergantung penuh pada Primary Key masing-masing tabel; relasi *Many-to-Many* Favorit sudah dipisah ke tabel `favorites`.
* **3NF (Bebas Ketergantungan Transitif):** Data akademik mahasiswa dipisah ke `student_profiles`; master Kategori, Mata Kuliah, dan Semester dipisah ke tabel referensi sendiri.
* **Denormalisasi Terkontrol:** Kolom `storage_quotas.used_bytes` menyimpan hasil agregasi total ukuran file mahasiswa agar pengecekan kuota berlangsung instan.

### Jaminan Konsistensi Kuota & Transaksi
1. Setiap operasi **Upload**, **Ganti File (`FR-12`)**, dan **Permanent Delete** wajib dijalankan di dalam **`DB::transaction()`**.
2. Di awal transaksi, baris kuota mahasiswa dikunci sementara menggunakan **`SELECT ... FOR UPDATE`** (`lockForUpdate()` di Eloquent).
3. Validasi `(used_bytes + new_file_size) <= quota_bytes` dilakukan setelah baris dikunci.
4. Untuk **Ganti File**, validasi menggunakan rumus selisih: `(used_bytes - old_file_size + new_file_size) <= quota_bytes`.
5. **Soft Delete (masuk Trash)** dan **Restore** tidak mengubah `used_bytes`. Hanya **Permanent Delete** yang mengurangi `used_bytes` setelah file fisik berhasil dihapus dari disk.

---

## 8. Referensi Data Awal (Initial Seeder Plan)

1. **Akun Administrator Awal:** 1 akun Admin utama STMIK IN Pekanbaru (`role = admin`, `status = active`).
2. **Kategori Awal (`categories`):**
   * `Tugas Kuliah`
   * `Makalah`
   * `Laporan Praktikum`
   * `Presentasi`
   * `Project / Source Code`
   * `Lainnya`
3. **Semester Awal (`semesters`):** `Semester 1` sampai `Semester 8`, ditambah `Semester Pendek`.
4. **Pengaturan Sistem Awal (`system_settings`):**
   * `default_quota_bytes` = `524288000` (500 MB)
   * `max_file_size_bytes` = `26214400` (25 MB)
   * `trash_retention_days` = `30`
   * `allowed_extensions` = `["pdf","doc","docx","xls","xlsx","ppt","pptx","txt","jpg","jpeg","png","webp","zip","rar"]`