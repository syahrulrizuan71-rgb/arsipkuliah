# PRODUCT REQUIREMENTS DOCUMENT (PRD) — ARSIPKULIAH

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | ARSIPKULIAH |
| **Versi Dokumen** | 1.0 (Final — Disetujui) |
| **Tanggal** | 30 November 2026 |
| **Target Pengguna** | Mahasiswa & Administrator STMIK IN Pekanbaru |
| **Stack Teknologi** | Laravel (PHP), MySQL, Blade, Tailwind CSS, JavaScript |
| **Arsitektur** | Modular Monolith (MVC + Service + Policy) |
| **Usulan Judul Akademik** | *Rancang Bangun Sistem Informasi Pengarsipan Digital Tugas dan Proyek Akademik Mahasiswa Berbasis Web pada STMIK IN Pekanbaru* *(menyesuaikan arahan dosen/kampus)* |

---

## 1. Gambaran Produk, Visi, dan Tujuan

**Definisi Produk:**
ARSIPKULIAH adalah aplikasi web pengarsipan digital khusus komunitas **STMIK IN Pekanbaru** untuk menyimpan, mengelompokkan, mencari, mengunduh, dan membagikan tugas serta proyek akademik secara aman. Setiap mahasiswa memiliki ruang penyimpanan berkuota sendiri dan kontrol penuh atas privasi arsipnya.

**Visi:**
Menjadi pusat dokumentasi perjalanan akademik pribadi mahasiswa STMIK IN Pekanbaru dari semester awal hingga lulus.

**Tujuan Utama:**
* Menyediakan penyimpanan digital terpusat agar file tugas tidak lagi tercecer atau hilang di perangkat lokal.
* Mempermudah pengelompokan dan pencarian ulang arsip berdasarkan kategori, mata kuliah, dan semester.
* Menyediakan ruang berbagi karya akademik yang aman khusus antar-mahasiswa kampus yang terverifikasi.
* Menjaga transparansi kapasitas penyimpanan melalui kuota terukur per akun.

---

## 2. Ruang Lingkup Produk (Scope)

### A. Masuk Versi 1.0 (In-Scope / MVP)
* Registrasi mahasiswa dengan data akademik + unggah foto KTM dan verifikasi manual oleh Administrator.
* Manajemen Arsip dengan pola **1 Arsip = 1 File** (project pemrograman diunggah dalam bentuk arsip `.zip`/`.rar`).
* Pengelompokan menggunakan **Kategori Datar (1 level)** yang dikelola Admin, **Mata Kuliah** (master Admin + opsi input manual "Lainnya"), **Semester**, dan **Tahun Akademik**.
* Pengaturan privasi **Privat** dan **Publik** (khusus mahasiswa terverifikasi yang login), izin download publik, dan fitur **Salin Link** berbasis kode acak (`UUID`).
* Manajemen kuota penyimpanan per mahasiswa (**default 500 MB**, batas **25 MB/file**), pemantauan sisa kuota, dan validasi ketat sebelum upload.
* Pencarian judul, filter multi-kriteria, sorting, Favorit, Trash (retensi **30 hari**), Restore, Permanent Delete, dan Riwayat Aktivitas.
* Katalog Arsip Publik, pelaporan arsip bermasalah, dan moderasi Administrator.
* Dashboard Mahasiswa minimalis (2 kolom tanpa panel kanan permanen) dan Dashboard Administrator.

### B. Ditunda ke Versi 2.0 (Out-of-Scope v1.0)
* Fitur komentar/diskusi pada arsip publik (`D07`).
* Kategori/folder pribadi buatan mahasiswa (`D08`) dan struktur folder bertingkat (*nested folders*).
* Multi-file dalam satu entri arsip dan fitur otomatis kompresi ZIP oleh server (`D10`).
* Integrasi langsung dengan SIAKAD kampus.
* Kebijakan otomatis akun alumni setelah lulus (`D09` — masih **TBD**).

---

## 3. Peran Pengguna & Matriks Hak Akses

Sistem memiliki dua peran utama (**Mahasiswa** dan **Administrator**). Pengunjung tanpa login (**Tamu**) hanya dapat melihat halaman informasi umum, halaman login, dan halaman registrasi.

### Status Akun Mahasiswa
1. **`pending`:** Baru mendaftar, menunggu verifikasi Admin. Belum dapat mengakses dashboard utama, upload, atau katalog publik.
2. **`active`:** Sudah diverifikasi Admin. Memiliki akses penuh sesuai hak Mahasiswa.
3. **`rejected`:** Verifikasi ditolak Admin (disertai alasan singkat). Mahasiswa dapat memperbaiki data/foto KTM atau mendaftar ulang sesuai kebijakan.
4. **`inactive` / `suspended`:** Akun dinonaktifkan oleh Admin. Mahasiswa tidak dapat login dan arsip publik miliknya disembunyikan sementara dari Katalog Publik.

### Matriks Hak Akses

| Aktivitas | Tamu | Mahasiswa (`pending`) | Pemilik Arsip (`active`) | Mahasiswa Lain (`active`) | Administrator |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Akses halaman login & registrasi | Ya | Ya | Ya | Ya | Ya |
| Lihat halaman status verifikasi | Tidak | Ya | Tidak | Tidak | Tidak |
| Upload, edit, ganti file, hapus arsip sendiri | Tidak | Tidak | Ya | Tidak | Tidak |
| Lihat & unduh arsip **Privat** | Tidak | Tidak | Ya | Tidak | Tidak otomatis |
| Lihat Katalog & detail arsip **Publik** | Tidak | Tidak | Ya | Ya | Ya |
| Unduh arsip **Publik** | Tidak | Tidak | Ya | Sesuai izin pemilik | Hanya saat moderasi laporan |
| Atur privasi & izin download arsip | Tidak | Tidak | Ya | Tidak | Tidak *(hanya Unpublish saat moderasi)* |
| Salin & buka Share Link arsip Publik | Tidak *(diarahkan login)* | Tidak | Ya | Ya | Ya |
| Kelola Favorit & Trash sendiri | Tidak | Tidak | Ya | Tidak | Tidak |
| Laporkan arsip Publik bermasalah | Tidak | Tidak | Tidak | Ya | Tidak |
| Verifikasi akun, atur kuota, kelola master data | Tidak | Tidak | Tidak | Tidak | Ya |
| Moderasi laporan & lihat Audit Log sistem | Tidak | Tidak | Tidak | Tidak | Ya |

---

## 4. Kebutuhan Fungsional (Functional Requirements)

### 4.1 Autentikasi & Manajemen Akun
* **FR-01 (Registrasi Mahasiswa):** Mahasiswa mendaftar dengan Nama Lengkap, Email (unik), Password, NIM (unik), Program Studi, Angkatan, dan mengunggah foto KTM (format `.jpg`/`.jpeg`/`.png`, maks 2 MB). Foto KTM disimpan terpisah dan **tidak memotong kuota arsip**.
* **FR-02 (Login & Logout):** Pengguna masuk menggunakan Email/NIM dan Password. Sesi ditutup aman saat logout.
* **FR-03 (Verifikasi Mahasiswa):** Akun baru berstatus `pending`. Admin meninjau data NIM + foto KTM lalu menyetujui (`active`) atau menolak (`rejected` dengan catatan alasan).
* **FR-04 (Pengelolaan Profil):** Mahasiswa aktif dapat memperbarui nama, password, dan foto profil (NIM dan status akun tidak dapat diubah sendiri).
* **FR-05 (Pengelolaan Status Akun):** Admin dapat mengaktifkan atau menonaktifkan akun mahasiswa.

### 4.2 Manajemen Arsip (Inti)
* **FR-06 (Upload Arsip):** Mahasiswa mengunggah **1 file per arsip** melalui alur ringkas (*Klik Upload -> Pilih File -> Isi Metadata -> Tentukan Privasi -> Simpan*).
* **FR-07 (Metadata Arsip):** Setiap arsip wajib menyimpan Judul, Deskripsi singkat (opsional), Kategori, Mata Kuliah, Semester, Tahun Akademik, Visibilitas, dan Izin Download (jika publik).
* **FR-08 (Kategori Arsip):** Mahasiswa memilih satu kategori datar dari daftar sistem (contoh awal: *Tugas Kuliah, Makalah, Laporan Praktikum, Presentasi, Project / Source Code, Lainnya*).
* **FR-09 (Pengelompokan Mata Kuliah):** Mahasiswa memilih dari daftar Master Mata Kuliah milik Admin. Jika mata kuliah belum tersedia, mahasiswa dapat memilih opsi **"Lainnya"** dan menuliskan nama mata kuliah secara manual.
* **FR-10 (Pengelompokan Semester & Tahun Akademik):** Mahasiswa memilih Semester (Semester 1-8 / Semester Pendek) dan Tahun Akademik (misal `2026/2027`).
* **FR-11 (Edit Metadata):** Pemilik dapat mengubah judul, deskripsi, kategori, mata kuliah, semester, tahun akademik, privasi, dan izin download (selama arsip tidak sedang dikunci proses moderasi).
* **FR-12 (Penggantian File):** Pemilik dapat mengganti file fisik pada arsip yang sudah ada. Sistem wajib menghitung selisih ukuran file baru dikurangi file lama terhadap sisa kuota sebelum menyimpan, lalu menghapus file lama jika berhasil.
* **FR-13 (Download File Aman):** File diunduh melalui rute backend yang memverifikasi hak akses, tidak melalui tautan folder publik langsung.
* **FR-14 (Hapus Sementara / Soft Delete):** Menghapus arsip dari *Arsip Saya* memindahkannya ke **Trash** terlebih dahulu, bukan langsung menghapus permanen.

### 4.3 Pencarian, Filter, & Pengurutan
* **FR-15 (Pencarian Judul):** Mahasiswa dapat mencari arsip berdasarkan kata kunci judul (dan nama mata kuliah) melalui satu kotak pencarian utama.
* **FR-16 (Filter Kategori):** Menyaring daftar arsip berdasarkan kategori (tersedia juga sebagai tab filter cepat di atas tabel).
* **FR-17 (Filter Mata Kuliah):** Menyaring daftar arsip berdasarkan mata kuliah.
* **FR-18 (Filter Semester):** Menyaring daftar arsip berdasarkan semester.
* **FR-19 (Sorting):** Mengurutkan daftar arsip berdasarkan tanggal terbaru/terlama, judul (A-Z / Z-A), atau ukuran file.

### 4.4 Manajemen Privasi & Berbagi
* **FR-20 (Status Privat):** Default atau pilihan eksplisit saat upload. Hanya pemilik yang dapat melihat dan mengunduh.
* **FR-21 (Status Publik):** Menampilkan arsip di **Katalog Arsip Publik** khusus mahasiswa STMIK IN Pekanbaru yang sudah login dan berstatus `active`.
* **FR-22 (Izin Download Publik):** Pada arsip Publik, pemilik dapat menentukan apakah mahasiswa lain **boleh mengunduh** atau **hanya melihat informasi metadata/detail**.
* **FR-23 (Pencabutan Akses Instan):** Mengubah arsip dari Publik menjadi Privat wajib seketika menghilangkannya dari Katalog Publik dan memutus akses mahasiswa lain.
* **FR-24 (Share Link Wajib Login):** Pemilik (dan mahasiswa aktif untuk arsip publik) dapat menyalin URL halaman detail arsip yang memakai kode acak (`UUID`). Siapa pun yang membuka tautan tersebut wajib login & berstatus `active`; jika arsip sudah berubah menjadi Privat atau masuk Trash, sistem menampilkan halaman akses ditolak/tidak tersedia.

### 4.5 Manajemen Storage & Kuota
* **FR-25 (Kuota per Mahasiswa):** Setiap mahasiswa aktif otomatis mendapat kuota awal **500 MB** (`524.288.000 bytes`) yang terpisah antar-akun.
* **FR-26 (Perhitungan Storage Akurat):** Seluruh pemakaian kuota dihitung dalam satuan **`bytes`** berdasarkan total ukuran file arsip aktif + arsip di Trash milik mahasiswa tersebut.
* **FR-27 (Validasi Sebelum Upload):** Sistem menolak upload jika ukuran file melebihi **25 MB**, ekstensi/MIME tidak diizinkan, atau sisa kuota tidak mencukupi.
* **FR-28 (Informasi Kapasitas Tersisa):** Widget kuota di sidebar kiri bawah dan halaman *Detail Storage* menampilkan total kuota, kapasitas terpakai, sisa kuota, dan persentase (*progress bar*).
* **FR-29 (Pengelolaan Kuota oleh Admin):** Admin dapat mengubah batas kuota default sistem maupun menyesuaikan kuota khusus untuk mahasiswa tertentu.

### 4.6 Fitur Pendukung & Moderasi
* **FR-30 (Favorit):** Mahasiswa dapat menandai arsip milik sendiri maupun arsip publik orang lain sebagai Favorit agar cepat ditemukan kembali.
* **FR-31 (Trash):** Menyimpan arsip yang dihapus sementara dengan masa simpan **30 hari**.
* **FR-32 (Restore Arsip):** Mahasiswa dapat memulihkan arsip dari Trash kembali ke *Arsip Saya* beserta metadata aslinya.
* **FR-33 (Permanent Delete):** Mahasiswa dapat menghapus permanen arsip dari Trash (atau sistem membersihkannya otomatis setelah melewati 30 hari). File fisik dihapus dari server dan pemakaian kuota langsung berkurang.
* **FR-34 (Riwayat Aktivitas):** Mahasiswa dapat melihat log aktivitas pribadinya (upload, edit, ganti file, ubah privasi, hapus, restore). Admin melihat audit log operasional sistem.
* **FR-35 (Katalog Arsip Publik):** Halaman khusus untuk menjelajahi, mencari, dan menyaring arsip publik mahasiswa lain lengkap dengan informasi nama pemilik (dan prodi/angkatan), mata kuliah, serta tombol download (jika diizinkan).
* **FR-36 (Pelaporan Arsip):** Mahasiswa dapat melaporkan arsip publik yang melanggar aturan (misal konten tidak pantas, spam, atau pelanggaran hak cipta) dengan memilih alasan laporan.
* **FR-37 (Moderasi Admin):** Admin meninjau daftar laporan arsip publik dan dapat memilih tindakan: **Tolak Laporan** (arsip kembali normal) atau **Unpublish / Takedown Publik** (arsip otomatis dipaksa menjadi Privat dengan flag moderasi sehingga tidak lagi tampil di Katalog Publik, disertai notifikasi alasan ke pemilik).
* **FR-38 (Dashboard Mahasiswa):** Menampilkan sapaan singkat, tombol **Upload File**, kartu kategori (gaya kartu folder), 1 baris **Arsip Terbaru** (4 item), daftar arsip ringkas dengan tab filter, dan widget kuota di sidebar.
* **FR-39 (Dashboard Administrator):** Menampilkan ringkasan operasional penting (jumlah pendaftar `pending`, total mahasiswa aktif, total penggunaan storage server, dan jumlah laporan arsip yang perlu ditinjau) serta menu manajemen akun, master data, kuota, laporan, dan audit log.

---

## 5. Aturan Bisnis & Kebijakan Sistem (Business Rules)

1. **Aturan Ekstensi & Keamanan File (`D02`, `D03`):**
   * Ukuran maksimal per file: **25 MB**.
   * Ekstensi diizinkan: `.pdf`, `.doc`, `.docx`, `.xls`, `.xlsx`, `.ppt`, `.pptx`, `.txt`, `.jpg`, `.jpeg`, `.png`, `.webp`, `.zip`, `.rar`.
   * File *source code* (seperti `.php`, `.js`, `.html`, `.py`, `.sql`) wajib dikompres menjadi `.zip` atau `.rar` sebelum diunggah.
   * File disimpan di *private storage* Laravel dengan nama acak aman (`UUID`), tidak pernah dieksekusi oleh server, tidak diekstrak otomatis, dan dikirim menggunakan header *force download*.
2. **Aturan Konsistensi Kuota:**
   * Arsip di Trash **tetap dihitung** ke pemakaian kuota sampai dihapus permanen (*permanent delete*).
   * Upload bersamaan (*concurrent uploads*) wajib ditangani dengan **Database Transaction + Row Locking** agar kuota tidak pernah terlampaui.
   * Jika proses simpan database gagal setelah file terunggah, file fisik wajib segera dihapus agar tidak menyisakan *orphan file*.
   * Jika Admin menurunkan batas kuota seorang mahasiswa hingga lebih kecil dari pemakaian saat ini, **arsip lama tidak boleh terhapus otomatis**; mahasiswa hanya tidak bisa mengunggah file baru sampai ia menghapus sebagian arsip hingga berada di bawah batas kuota baru.
3. **Aturan Moderasi vs Privasi Admin (`D06`):**
   * Admin **tidak memiliki akses otomatis** ke arsip Privat mahasiswa.
   * Ketika sebuah arsip Publik dilaporkan oleh mahasiswa lain, status moderasinya berubah menjadi **`under_review`**. Selama berstatus `under_review`, pemilik sementara **tidak dapat mengubah arsip ke Privat atau menghapus permanen** hingga Admin menyelesaikan pemeriksaan.
   * Tindakan moderasi maksimal Admin terhadap konten arsip yang melanggar adalah **Unpublish** (menarik dari Katalog Publik) dan/atau menonaktifkan akun pemilik jika pelanggaran berulang.
4. **Aturan Dampak Perubahan Status terhadap Favorit & Share Link:**
   * Jika sebuah arsip Publik yang di-Favoritkan oleh mahasiswa lain diubah pemiliknya menjadi **Privat**, masuk **Trash**, di-**Unpublish** Admin, atau pemiliknya dinonaktifkan, maka arsip tersebut **otomatis disembunyikan** dari daftar Favorit mahasiswa lain dan Share Link-nya otomatis menolak akses.
   * Jika pemilik suatu saat mengembalikan arsip tersebut menjadi Publik lagi, tautan `UUID` yang sama dapat diakses kembali.
5. **Aturan Anti-IDOR:**
   * Seluruh rute akses arsip publik maupun privat wajib menggunakan **`UUID`** (bukan auto-increment ID) dan melewati pemeriksaan **Laravel Policy** di backend.

---

## 6. Kebutuhan Nonfungsional (Non-Functional Requirements)

* **Keamanan (*Security*):** Password di-hash (`bcrypt`/`argon2`), proteksi CSRF aktif, validasi input di backend (*Form Request*), pembatasan percobaan login & upload (*Rate Limiting*), pengecekan ekstensi + MIME type, serta *private storage*.
* **Privasi (*Privacy*):** Isolasi data ketat per pemilik dan pembatasan katalog publik khusus mahasiswa terverifikasi.
* **Antarmuka & Pengalaman Pengguna (*Usability & UI*):**
  * Layout **2 kolom** (Sidebar Kiri + Area Utama) — tanpa panel kanan permanen agar layar lapang dan tidak mengulang informasi.
  * Detail arsip ditampilkan via *slide-over panel* (laci samping) saat diklik atau di halaman detail khusus.
  * Palet warna netral bersih, minim teks, minim badge/statistik, dan responsif penuh di desktop maupun smartphone (sidebar menjadi drawer di layar HP).
* **Performa (*Performance*):** Daftar arsip, katalog publik, dan log aktivitas wajib memakai *pagination* dan indeks database pada kolom pencarian/filter.
* **Keandalan (*Reliability*):** Konsistensi antara metadata MySQL, nilai kuota, dan file fisik dijaga memakai transaksi database.
* **Pemulihan (*Backup*):** Database MySQL dan direktori *private storage* harus dapat dicadangkan secara terpisah namun konsisten.

---

## 7. Kriteria Keberhasilan (Acceptance Criteria)

Sistem versi 1.0 dinyatakan memenuhi syarat jika lulus seluruh kriteria berikut:

* **AC-01:** Mahasiswa dapat mendaftar dengan data NIM unik dan foto KTM, lalu otomatis berstatus `pending`.
* **AC-02:** Mahasiswa berstatus `pending`, `rejected`, atau `inactive` tidak dapat mengakses dashboard, upload, maupun katalog publik.
* **AC-03:** Admin dapat memverifikasi (menyetujui/menolak) pendaftaran mahasiswa berdasarkan data & foto KTM.
* **AC-04:** Mahasiswa aktif dapat login, logout, dan memperbarui profil dasarnya.
* **AC-05:** Mahasiswa aktif dapat mengunggah arsip (1 file, maks 25 MB, ekstensi valid) dengan metadata lengkap, termasuk opsi mata kuliah "Lainnya".
* **AC-06:** Foto KTM tidak mengurangi kuota penyimpanan arsip mahasiswa.
* **AC-07:** Mahasiswa dapat mengunduh arsip miliknya sendiri melalui backend dengan aman.
* **AC-08:** Mahasiswa tidak dapat melihat, mengedit, menghapus, atau mengunduh arsip Privat milik pengguna lain (termasuk dengan menebak URL/ID).
* **AC-09:** File di *private storage* tidak dapat dibuka melalui URL langsung di browser tanpa melalui autentikasi & otorisasi backend.
* **AC-10:** Arsip Publik hanya dapat dilihat oleh mahasiswa STMIK IN Pekanbaru yang sudah login dan berstatus `active`; pengunjung tanpa login dialihkan ke halaman login.
* **AC-11:** Jika izin download arsip Publik dimatikan oleh pemilik, mahasiswa lain hanya dapat melihat detail metadata dan tombol/endpoint download ditolak oleh server.
* **AC-12:** Mengubah arsip dari Publik menjadi Privat seketika menghapusnya dari Katalog Publik, menyembunyikannya dari Favorit orang lain, dan memutus akses Share Link.
* **AC-13:** Share Link menggunakan kode `UUID` dan tetap mewajibkan login mahasiswa terverifikasi.
* **AC-14:** Upload ditolak jika ukuran file melebihi 25 MB, format tidak diizinkan, atau sisa kuota tidak mencukupi (termasuk saat 2 upload dijalankan bersamaan).
* **AC-15:** Mengganti file pada arsip yang sudah ada (`FR-12`) menghitung ulang selisih kuota secara akurat dan menghapus file lama dari disk.
* **AC-16:** Kegagalan saat proses upload/ganti file tidak meninggalkan data rusak di MySQL maupun file yatim (*orphan file*) di penyimpanan.
* **AC-17:** Menghapus arsip memindahkannya ke Trash (kuota belum berkurang), Restore mengembalikannya ke *Arsip Saya*, dan Permanent Delete menghapus file fisik serta langsung mengurangi pemakaian kuota.
* **AC-18:** Mahasiswa dapat mencari arsip berdasarkan judul serta menyaring berdasarkan kategori, mata kuliah, semester, dan urutan (*sorting*).
* **AC-19:** Mahasiswa dapat menandai dan melepas tanda Favorit pada arsip miliknya maupun arsip publik.
* **AC-20:** Mahasiswa dapat melaporkan arsip Publik; selama berstatus `under_review`, pemilik tidak dapat memprivat/menghapus permanen arsip tersebut.
* **AC-21:** Admin dapat meninjau laporan dan melakukan *Unpublish* arsip Publik yang melanggar tanpa mendapatkan akses ke arsip Privat mahasiswa.
* **AC-22:** Admin dapat mengelola akun mahasiswa, mengatur kuota (default maupun per akun), mengelola kategori/mata kuliah/semester, dan melihat Audit Log.
* **AC-23:** Antarmuka responsif dan nyaman digunakan di layar laptop maupun HP tanpa *horizontal overflow* pada daftar arsip.
* **AC-24:** Pengujian otomatis (*Feature/Authorization Test*) di Laravel membuktikan seluruh aturan kepemilikan, privasi, kuota, dan peran berjalan sesuai ketentuan.

---

## 8. Ringkasan Status Keputusan

### Keputusan yang Sudah Dikunci di PRD 1.0
* **`D01` Kuota Default:** 500 MB per mahasiswa.
* **`D02` Maksimal Ukuran File:** 25 MB per file.
* **`D03` Ekstensi Diizinkan:** Dokumen, gambar, dan `.zip`/`.rar` (source code wajib dikompres).
* **`D04` Verifikasi Mahasiswa:** Manual oleh Admin menggunakan data NIM + Prodi + Angkatan + foto KTM.
* **`D05` Retensi Trash:** 30 hari.
* **`D06` Moderasi vs Privasi Admin:** Admin tidak punya akses otomatis ke arsip privat; arsip publik yang dilaporkan dikunci sementara (`under_review`) dan dapat di-*Unpublish* Admin.
* **`D07` Komentar:** Ditunda ke v2.0.
* **`D08` Kategori Pribadi:** Ditunda ke v2.0 (v1.0 pakai Kategori datar dari Admin).
* **`D10` Jumlah File per Arsip:** 1 Arsip = 1 File (multi-file ditunda ke v2.0).
* **`D11` Share Link:** Masuk v1.0 melalui URL `UUID` arsip (wajib login & terverifikasi).
* **`D12` Panel Detail Kanan:** Dihapus sebagai panel permanen (layout 2 kolom; detail lewat *slide-over* atau halaman detail).

### Item yang Masih Berstatus TBD
| ID | Item TBD | Rencana Waktu Penentuan |
| :--- | :--- | :--- |
| **`D09`** | Kebijakan akun mahasiswa setelah lulus (alumni) | Versi 2.0 / Kebijakan kampus |
| **`D13`** | Versi spesifik Laravel, PHP, dan MySQL | Tahap 0.5 (System Architecture) |
| **`D14`** | Hosting dan kapasitas server produksi | Tahap 0.5 / Sebelum Phase 8 (Release) |