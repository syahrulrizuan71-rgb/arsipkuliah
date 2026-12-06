# UI/UX & DESIGN REFERENCE — ARSIPKULIAH

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | ARSIPKULIAH |
| **Versi Dokumen** | 1.0 (Final — Disetujui) |
| **Tanggal** | 30 November 2026 |
| **Basis Rancangan** | `prd.md`, `ERD & DATABASE DESIGN.md`, `SYSTEM ARCHITECTURE.md` |
| **Referensi Visual** | `docs/reference-dashboard.jpg` *(diadaptasi menjadi lebih sederhana)* |
| **Teknologi UI** | Laravel Blade + Tailwind CSS + Alpine.js (interaksi ringan) |
| **Status** | Siap Implementasi |

---

## 1. Filosofi & Prinsip Utama Desain

> **"PENGGUNA HARUS BISA MEMAHAMI FUNGSI UTAMA HALAMAN HANYA DENGAN SEKALI MELIHAT."**

1. **Minimalis & Lega (*Breathing Room*):** Gunakan ruang kosong (*whitespace*) yang cukup. Jangan menjejali halaman dengan teks penjelasan panjang, kartu statistik berlebihan, atau dekorasi yang tidak berfungsi.
2. **Layout 2 Kolom (Tanpa Panel Kanan Permanen):** Hanya terdiri dari **Sidebar Kiri** dan **Area Konten Utama**. Detail arsip tidak memakan layar secara permanen, melainkan dibuka lewat *Slide-Over Panel* (laci samping dari kanan) saat item diklik.
3. **Aksi Utama Langsung Terlihat:** Tombol **`Upload File`** berwarna kontras gelap selalu berada di posisi kanan atas area konten utama pada Dashboard dan Arsip Saya.
4. **Satu Sumber Pencarian:** Hanya ada **1 kotak pencarian aktif** di halaman daftar arsip agar pengguna tidak bingung memilih kotak pencarian mana yang dipakai.
5. **Konsisten di Laptop & HP:** Nyaman dipakai mahasiswa baik saat mengerjakan tugas di laptop maupun saat cepat mencari file dari HP.

---

## 2. Sistem Visual (Design Tokens — Tailwind CSS)

### 2.1 Palet Warna (Dominan Netral)
| Peran Warna | Token Tailwind | Kode Hex (Acuan) | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Canvas / Latar Aplikasi** | `bg-neutral-50` | `#FAFAFA` | Latar belakang utama area konten |
| **Permukaan Kartu & Sidebar** | `bg-white` | `#FFFFFF` | Sidebar, header, kartu kategori, tabel, modal |
| **Garis Tepi (*Border*)** | `border-neutral-200` | `#E5E5E5` | Pembatas halus antar panel, kartu, dan baris tabel |
| **Teks Utama** | `text-neutral-900` | `#171717` | Judul halaman, judul arsip, label aktif |
| **Teks Sekunder** | `text-neutral-500` | `#737373` | Metadata (mata kuliah, semester, tanggal, ukuran file) |
| **Aksi Utama (*Primary CTA*)** | `bg-neutral-900 hover:bg-neutral-800 text-white` | `#171717` | Tombol `Upload File`, `Simpan`, `Login` |
| **Aksi Sekunder** | `bg-white border-neutral-200 hover:bg-neutral-50 text-neutral-700` | `#FFFFFF` | Tombol `Batal`, `Filter`, `Salin Link` |
| **Status Publik** | `bg-emerald-50 text-emerald-700 border-emerald-200` | Hijau lembut | Indikator arsip Publik / Akun Aktif |
| **Status Privat** | `bg-neutral-100 text-neutral-600 border-neutral-200` | Abu-abu netral | Indikator arsip Privat |
| **Peringatan / Pending** | `bg-amber-50 text-amber-700 border-amber-200` | Kuning lembut | Status `pending`, `under_review`, kuota > 80% |
| **Bahaya / Error** | `bg-red-50 text-red-700 border-red-200` | Merah lembut | Hapus permanen, akun ditolak, kuota > 95% |

*Catatan Warna Ikon Jenis File (Sentuhan Warna Minimalis):*
Gunakan ikon jenis file berukuran kecil (`20px–24px`) dengan aksen lembut agar mata langsung mengenali tipe dokumen tanpa membuat layar ramai:
* **PDF:** Merah lembut (`text-red-500`)
* **Word (`.doc`/`.docx`):** Biru lembut (`text-blue-600`)
* **Excel (`.xls`/`.xlsx`):** Hijau lembut (`text-emerald-600`)
* **PowerPoint (`.ppt`/`.pptx`):** Oranye lembut (`text-orange-500`)
* **ZIP/RAR (Source Code):** Ungu/Amber lembut (`text-violet-600`)
* **Gambar (`.jpg`/`.png`/`.webp`):** Teal lembut (`text-teal-600`)

### 2.2 Tipografi
* **Font Utama:** `Inter` atau `Plus Jakarta Sans` (fallback: `system-ui, sans-serif`).
* **Skala Teks:**
  * Judul Halaman: `text-xl font-semibold text-neutral-900` (`20px`)
  * Subjudul Bagian (*Recent*, *Semua Arsip*): `text-sm font-semibold text-neutral-800` (`14px`)
  * Isi Tabel & Formulir: `text-sm text-neutral-700` (`14px`)
  * Metadata / Keterangan Tambahan: `text-xs text-neutral-500` (`12px`)

### 2.3 Radius, Bayangan, & Ikon
* **Border Radius:** Kartu & panel `rounded-xl` (`12px`); tombol, input, dan item menu aktif `rounded-lg` (`8px`).
* **Bayangan (*Shadow*):** Sangat minimal. Prioritaskan garis tepi tipis `border border-neutral-200` daripada shadow tebal. Gunakan `shadow-sm` hanya untuk kartu interaktif saat di-hover dan `shadow-xl` untuk Modal/Slide-Over.
* **Ikon:** Gunakan satu paket ikon seragam bergaya garis (*outline*), disarankan **Lucide Icons** (via SVG Blade components) dengan ketebalan garis `1.75px`.

---

## 3. Struktur Layout Utama (2 Kolom)

### 3.1 Kerangka Desktop (`>= 1024px`)
~~~text
+-----------------------+-------------------------------------------------------+
|  [Logo] ARSIPKULIAH   |  Breadcrumb (mis: Dashboard > Arsip Saya)   [Notif]   |
+-----------------------+-------------------------------------------------------+
|  MENU UTAMA           |                                                       |
|  - Dashboard          |  [Judul Halaman]                    [ + Upload File ] |
|  - Arsip Saya         |                                                       |
|  - Favorit            |  ---------------------------------------------------  |
|  - Sampah             |                                                       |
|                       |  [ Area Konten Utama — Lebar & Bersih ]               |
|  KAMPUS & AKUN        |  (Kartu Kategori -> Arsip Terbaru -> Daftar Arsip)    |
|  - Arsip Publik       |                                                       |
|  - Pengaturan         |                                                       |
|                       |                                                       |
|  (ruang fleksibel)    |                                                       |
|                       |                                                       |
|  +-----------------+  |                                                       |
|  | Penyimpanan     |  |                                                       |
|  | 125 MB / 500 MB |  |                                                       |
|  | [====---------] |  |                                                       |
|  | Detail Storage  |  |                                                       |
|  +-----------------+  |                                                       |
|  [Avatar] Nama Mhs    |                                                       |
|           NIM · Prodi |                                                       |
+-----------------------+-------------------------------------------------------+
~~~

### 3.2 Detail Bagian Kerangka
* **Sidebar Kiri (Lebar tetap `w-64` / `256px`):**
  * **Atas:** Logo minimalis + tulisan **ARSIPKULIAH**.
  * **Navigasi Tengah (Ringkas, maksimal 6 menu):**
    * Grup `MENU UTAMA`: **Dashboard**, **Arsip Saya**, **Favorit**, **Sampah**.
    * Grup `KAMPUS & AKUN`: **Arsip Publik**, **Pengaturan** *(mencakup Profil & Riwayat Aktivitas)*.
    * Menu aktif ditandai latar `bg-neutral-100 text-neutral-900 font-medium`.
  * **Widget Kuota Penyimpanan (Bawah Sidebar):**
    * Menampilkan label `Penyimpanan`, angka singkat (misal `125 MB dari 500 MB terpakai`), *progress bar* tipis (berubah kuning di `> 80%`, merah di `> 95%`), dan tautan teks kecil `Lihat detail` (tanpa tombol Upgrade).
  * **Kartu Profil (Paling Bawah):**
    * Avatar inisial/foto kecil + Nama Mahasiswa + subteks singkat `NIM` + menu dropdown ringan (`Pengaturan`, `Keluar`).
* **Top Header (Tinggi `h-16` / `64px`):**
  * **Kiri:** Tombol hamburger (khusus mobile) + **Breadcrumb** (contoh: `Dashboard > Arsip Saya`).
  * **Kanan:** Cukup 1 ikon notifikasi ringan (jika ada info moderasi/verifikasi) atau tombol cepat tanpa deretan ikon dekoratif yang tidak terpakai.

---

## 4. Blueprint Halaman Mahasiswa

### 4.1 Halaman Autentikasi & Status Verifikasi (Layout Guest — 1 Kolom Terpusat)
* **Login:** Kartu putih bersih di tengah layar (`max-w-md`). Input `Email atau NIM`, `Password`, checkbox `Ingat saya`, tombol hitam `Masuk`, dan tautan `Daftar sebagai Mahasiswa STMIK IN`.
* **Registrasi Mahasiswa:** Kartu terpusat (`max-w-lg`) tersusun rapi 2 baris ringkas: Nama Lengkap, Email, NIM, Program Studi, Angkatan, Password, dan area **Unggah Foto KTM** (*drag & drop* ringan dengan pratinjau gambar + keterangan singkat *"Foto KTM hanya untuk verifikasi kampus & tidak mengurangi kuota penyimpanan"*).
* **Halaman Status Verifikasi (`/verification-notice`):**
  * Status `pending`: Ikon jam, judul *"Akun Sedang Diverifikasi Admin"*, ringkasan data NIM & Prodi, tombol `Keluar`.
  * Status `rejected`: Ikon peringatan, tampilkan alasan penolakan dari Admin (`verification_note`), dan tombol untuk mengunggah ulang foto KTM / memperbaiki data.

### 4.2 Dashboard Mahasiswa (`/dashboard`)
1. **Header Konten:** Sapaan ringkas (`Halo, [Nama Depan]`) di kiri + tombol hitam **`+ Upload File`** di kanan.
2. **Bagian 1 — Kategori Arsip (Gaya Kartu Folder):**
   * Grid 3–4 kolom (`grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4`).
   * Isi tiap kartu cukup 3 elemen: ikon folder/kategori, nama kategori (misal `Project / Source Code`), dan 1 baris info kecil (`12 file · 84 MB`).
   * Klik kartu langsung membuka `/archives?category=...`.
3. **Bagian 2 — Arsip Terbaru (*Recent Files*):**
   * Dibatasi **1 baris saja (maksimal 4 kartu)** (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3`).
   * Isi tiap kartu ringkas: ikon jenis file, judul (potong 1 baris dengan `truncate`), dan tanggal upload. Klik kartu membuka *Slide-Over Detail*.
4. **Bagian 3 — Daftar Arsip Terbaru (Tabel Ringkas):**
   * Dilengkapi **tab filter kategori cepat** (`Semua`, `Tugas Kuliah`, `Makalah`, `Project`, dst.) + 1 kotak pencarian ringan + tautan `Lihat semua`.
   * Menampilkan 5–10 arsip terbaru dengan kolom yang sama seperti halaman Arsip Saya.

### 4.3 Halaman Arsip Saya (`/archives`)
* **Toolbar Filter (1 Baris Rapi):**
  * Tab kategori cepat di bagian atas.
  * Baris kontrol di bawahnya: 1 kotak **Cari judul atau mata kuliah**, dropdown **Mata Kuliah**, dropdown **Semester**, dropdown **Urutkan** (`Terbaru`, `Terlama`, `Judul A–Z`, `Ukuran`), serta tombol **`+ Upload File`**.
* **Tabel Arsip (Desktop) / Kartu Arsip (Mobile):**
  * **5 Kolom Inti saja (tidak terlalu lebar):**
    1. **Judul Arsip** *(ikon tipe file + judul + subteks singkat nama file/ekstensi)*
    2. **Mata Kuliah & Semester** *(contoh: `Pemrograman Web` · subteks `Semester 5 · 2026/2027`)*
    3. **Visibilitas** *(1 pill kecil halus: `Privat` atau `Publik`, ditambah penanda kecil jika `Ditinjau Admin` / `Unpublished`)*
    4. **Ukuran & Tanggal** *(contoh: `4.2 MB` · subteks `30 Nov 2026`)*
    5. **Aksi** *(tombol cepat: Unduh, Favorit, dan menu titik tiga `...` berisi Detail, Edit Metadata, Ganti File, Salin Link, Hapus ke Sampah)*
* **Slide-Over Detail Arsip (Laci Kanan Muncul Saat Diklik):**
  * Menggantikan panel kanan permanen.
  * Menampilkan: Judul, Kategori, Mata Kuliah, Semester & Tahun Akademik, Deskripsi, info file (nama asli, tipe, ukuran), status privasi & izin download, jumlah unduhan, serta tombol aksi lengkap (`Unduh`, `Salin Link`, `Edit`, `Ganti File`, `Hapus`).
  * Jika arsip berstatus `unpublished` oleh Admin, tampilkan kotak catatan singkat alasan moderasi (`moderation_note`).

### 4.4 Alur Upload Arsip (Modal / Halaman Ringkas — Target 1 Langkah)
Alur wajib mengikuti PRD: **Klik Upload -> Pilih File -> Isi Metadata -> Tentukan Privasi -> Simpan**.
* **Zona File (Paling Atas):** Area *drag & drop* atau klik pilih file. Begitu file dipilih, tampilkan nama file, ukuran file, dan validasi instan. Sertakan catatan kecil: *"Maks 25 MB. Project source code harap dikompres ke .zip / .rar."*
* **Form Metadata (Rapi 2 Kolom di Desktop):**
  * `Judul Arsip` (otomatis menyarankan dari nama file tanpa ekstensi, tetap bisa diedit).
  * `Kategori` (dropdown).
  * `Mata Kuliah` (dropdown master; jika memilih `Lainnya`, otomatis muncul 1 input teks `Nama Mata Kuliah` tepat di bawahnya).
  * `Semester` & `Tahun Akademik` (berdampingan).
  * `Deskripsi Singkat` (opsional, textarea 2 baris).
* **Pengaturan Privasi (Toggle Sederhana):**
  * Pilihan radio bersih: **Privat** atau **Publik**.
  * Jika memilih **Publik**, muncul 1 checkbox tambahan: `Izinkan mahasiswa lain mengunduh file ini` (default tercentang).
* **Tombol Bawah:** `Batal` dan `Simpan Arsip` (dengan indikator *loading* saat proses upload).

### 4.5 Halaman Katalog Arsip Publik (`/public-archives`)
* Header halaman: Judul **Arsip Publik Kampus** + subjudul 1 baris (*"Karya dan tugas yang dibagikan oleh mahasiswa STMIK IN Pekanbaru"*).
* Toolbar pencarian & filter (Judul/MK, Kategori, Mata Kuliah, Semester, Sorting).
* Daftar arsip publik menampilkan: **Judul Arsip**, **Pemilik** (Nama + Prodi/Angkatan), **Mata Kuliah & Semester**, **Ukuran**, dan **Aksi** (`Detail`, `Favorit`, `Salin Link`, tombol `Unduh` hanya aktif jika `allow_download = true`, dan opsi `Laporkan Arsip` di menu titik tiga).

### 4.6 Halaman Pendukung Lainnya
* **Favorit (`/favorites`):** Tampilan tabel yang identik dengan Arsip Saya, menampilkan arsip milik sendiri maupun arsip publik yang masih tersedia.
* **Sampah (`/trash`):**
  * Banner info halus: *"Arsip di Sampah tetap dihitung ke kuota penyimpanan dan akan dihapus permanen otomatis setelah 30 hari."*
  * Setiap baris menampilkan sisa hari penyimpanan, tombol **`Pulihkan`** (`Restore`), dan tombol **`Hapus Permanen`** (wajib modal konfirmasi).
* **Detail Storage (`/storage`):** Ringkasan visual pemakaian kuota, rincian pemakaian per Kategori (+ Sampah), dan daftar 5 file terbesar.
* **Pengaturan (`/settings`):** Tab sederhana berisi **Profil & Password** (NIM *read-only*) dan **Riwayat Aktivitas**.

---

## 5. Blueprint Halaman Administrator (`/admin/*`)

Dashboard Admin menggunakan **bahasa visual yang sama** (putih, netral, bersih) dengan sidebar khusus Admin:
* **Menu Sidebar Admin:**
  * `Dashboard`
  * `Verifikasi Mahasiswa` *(badge jumlah `pending`)*
  * `Kelola Mahasiswa` *(status akun & kuota)*
  * `Master Data` *(Kategori, Mata Kuliah, Semester)*
  * `Laporan Arsip` *(badge jumlah `pending`)*
  * `Audit Log`
  * `Pengaturan Sistem`
* **Dashboard Admin:** Maksimal **4 kartu ringkasan operasional** (`Menunggu Verifikasi`, `Mahasiswa Aktif`, `Total Storage Terpakai`, `Laporan Menunggu`) + 2 tabel cepat di bawahnya.
* **Halaman Verifikasi Mahasiswa:** Daftar pendaftar `pending` dengan pratinjau foto KTM dari private storage + tombol **`Setujui`** dan **`Tolak`** (wajib alasan).
* **Halaman Moderasi Laporan:** Info pelapor, alasan laporan, link detail arsip, dan 2 keputusan: **`Tolak Laporan (Normal)`** atau **`Unpublish dari Publik`** (wajib alasan).

---

## 6. Komponen Interaksi & Umpan Balik Pengguna

* **Empty State:** Ikon sederhana, 1 kalimat singkat, dan 1 tombol aksi.
* **Toast Notification:** Muncul ringkas di pojok kanan atas selama 3–4 detik.
* **Modal Konfirmasi Destruktif:** Wajib sebelum **Hapus Permanen**, **Nonaktifkan Akun**, atau **Unpublish Arsip**.

---

## 7. Aturan Responsif (Desktop vs Mobile)

| Elemen | Laptop / Desktop (`>= 1024px`) | Smartphone (`< 768px`) |
| :--- | :--- | :--- |
| **Sidebar** | Tetap tampil di sisi kiri (`w-64`). | Tersembunyi; dibuka sebagai *Slide-in Drawer* lewat tombol hamburger di header. |
| **Kartu Kategori** | Grid 4 kolom. | Grid 2 kolom. |
| **Arsip Terbaru** | Grid 4 kolom (1 baris). | Grid 1 kolom (atau 2 kolom kompak). |
| **Daftar Arsip** | Tabel 5 kolom rapi. | Berubah otomatis menjadi **Daftar Kartu Vertikal (*Stacked List*)** agar tidak terjadi horizontal overflow (`AC-23`). |
| **Tombol Upload** | Di kanan atas judul halaman. | Tetap terlihat jelas di bagian atas halaman. |
| **Slide-Over Detail** | Laci kanan selebar `max-w-md` (`448px`). | Tampil penuh (`w-full`). |

---

## 8. Larangan Desain (Anti-Bloat Rules untuk Implementasi)

1. **DILARANG** menampilkan panel kanan permanen seperti pada gambar referensi mentah.
2. **DILARANG** menambahkan grafik/chart analitik dekoratif yang tidak diminta di PRD pada Dashboard Mahasiswa.
3. **DILARANG** memasang tombol `Upgrade Storage` atau menu fiktif (*Analytics, Clients, Support, Help Center*).
4. **DILARANG** menampilkan lebih dari 1 kotak pencarian di halaman yang sama.
5. **DILARANG** membuat halaman penuh warna mencolok atau gradasi neon; pertahankan tampilan bersih, netral, dan profesional.
6. **DILARANG** membuat tabel arsip meluber ke samping (*horizontal scroll*) pada layar smartphone.