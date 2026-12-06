# Panduan Deployment, Penjadwalan, & SOP Backup — ARSIPKULIAH

Dokumen ini menjadi panduan operasional bagi Administrator sistem **ARSIPKULIAH (STMIK IN Pekanbaru)** untuk menyiapkan server produksi yang aman, mengaktifkan pembersihan Sampah otomatis, serta menjalankan pencadangan (*backup*) dan pemulihan (*recovery*) yang konsisten antara database MySQL dan *private storage*.

---

## 1. Checklist Persiapan Server Produksi

### A. Konfigurasi `.env` Produksi
Pastikan variabel environment berikut sudah diterapkan sebelum aplikasi dibuka untuk publik/kampus:

```env
APP_NAME=ARSIPKULIAH
APP_ENV=production
APP_DEBUG=false
APP_URL=https://arsipkuliah.stmikin.ac.id
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Jakarta

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=arsipkuliah
DB_USERNAME=arsipkuliah_user
DB_PASSWORD=GANTI_DENGAN_PASSWORD_KUAT

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

### B. Konfigurasi `php.ini` & Web Server
1. **PHP (`php.ini`):** Atur batas unggahan di atas batas maksimum aplikasi (25 MB) agar validasi tetap ditangani rapi oleh Laravel:
   ```ini
   upload_max_filesize = 32M
   post_max_size = 36M
   memory_limit = 256M
   max_execution_time = 60
   ```
   Pastikan ekstensi `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, dan `zip` aktif.
2. **Web Server (Nginx / Apache):**
   - Arahkan *Document Root* **hanya** ke direktori `public/` (misalnya `/var/www/arsipkuliah/public`).
   - Pada Nginx, atur `client_max_body_size 36M;` di blok `server` atau `http`.
   - Aktifkan HTTPS (TLS/SSL) dan blokir akses langsung ke file sensitif (`.env`, `.git`, `storage/`).
3. **HTTP Security Headers:** Aplikasi sudah menyertakan `SecurityHeadersMiddleware` pada grup `web` (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`).

### C. Izin Direktori (*Permissions*) & Larangan Symlink Private Storage
1. Berikan izin tulis hanya pada `storage/` dan `bootstrap/cache/` untuk user web server (misalnya `www-data` di Ubuntu/Debian):
   ```bash
   sudo chown -R www-data:www-data /var/www/arsipkuliah/storage /var/www/arsipkuliah/bootstrap/cache
   sudo chmod -R 775 /var/www/arsipkuliah/storage /var/www/arsipkuliah/bootstrap/cache
   ```
2. **LARANGAN KERAS SYMLINK PRIVATE STORAGE:**
   - **JANGAN** membuat symlink `public/storage` yang mengekspos `storage/app/private` ke web publik.
   - Seluruh arsip mahasiswa (`storage/app/private/archives`), foto KTM (`storage/app/private/ktm`), dan foto profil (`storage/app/private/avatars`) **wajib** tetap berada di luar folder `public/` dan hanya dilayani melalui controller backend setelah pemeriksaan autentikasi serta `ArchivePolicy`.

### D. Perintah Build, Migrasi, & Optimasi Cache Produksi
Jalankan urutan perintah berikut saat deployment pertama kali maupun saat pembaruan rilis:

```bash
cd /var/www/arsipkuliah

# 1. Instal dependensi produksi (tanpa dev dependencies)
composer install --no-dev --optimize-autoloader
npm ci && npm run build

# 2. Jalankan migrasi (tambahkan --seed HANYA pada instalasi pertama; JANGAN jalankan DemoSeeder di produksi)
php artisan migrate --force
# Khusus instalasi pertama:
# php artisan db:seed --force

# 3. Optimasi cache konfigurasi, rute, dan tampilan Blade
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### E. Pengamanan Akun Awal
- Setelah login pertama menggunakan `admin@arsipkuliah.test` / `password`, segera perbarui kata sandi Administrator menjadi kata sandi unik yang kuat.
- Pastikan `DemoSeeder` **tidak** dijalankan di server produksi.

---

## 2. Konfigurasi Cron Job (Auto-Purge Sampah > 30 Hari)

Aplikasi mendefinisikan jadwal harian di `routes/console.php`:
```php
Schedule::command('arsip:purge-trash')->daily();
```
Perintah `arsip:purge-trash` menghapus permanen arsip di Trash yang melampaui masa retensi (`system_settings.trash_retention_days`, default 30 hari) **kecuali** arsip yang berstatus `under_review`, menghapus file fisiknya di *private storage*, mengurangi `storage_quotas.used_bytes`, dan mencatat log `trash.auto_purged`.

### Linux Server (Crontab)
Buka crontab untuk user web server (`sudo crontab -u www-data -e`) dan tambahkan satu baris berikut:
```cron
* * * * * cd /var/www/arsipkuliah && php artisan schedule:run >> /dev/null 2>&1
```

### Windows Server (Task Scheduler)
Jika dijalankan di Windows Server, buat *Scheduled Task* yang berjalan setiap 1 menit dengan:
- **Program/script:** `C:\laragon\bin\php\php-8.4.x\php.exe` (sesuaikan path PHP)
- **Arguments:** `artisan schedule:run`
- **Start in:** `C:\laragon\www\arsipkuliah`

### Verifikasi Scheduler
Pastikan jadwal terbaca dengan baik:
```bash
php artisan schedule:list
php artisan arsip:purge-trash
```

---

## 3. SOP Backup & Recovery (Konsistensi MySQL + Private Storage)

Karena metadata arsip & nilai kuota disimpan di **MySQL** sedangkan berkas fisiknya tersimpan di **`storage/app/private`**, pencadangan keduanya **wajib dilakukan secara bersamaan dalam satu jendela snapshot** agar tidak terjadi ketidaksinkronan (*orphan file* atau record tanpa berkas fisik).

### A. Prosedur Backup Terjadwal (Harian — Disarankan Pukul 02:00 WIB)

#### Linux (Bash Script)
Simpan sebagai `/usr/local/bin/backup-arsipkuliah.sh` (izin `chmod 700`) dan jadwalkan via cron harian:

```bash
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/var/www/arsipkuliah"
BACKUP_DIR="/var/backups/arsipkuliah"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
DB_NAME="arsipkuliah"
DB_USER="arsipkuliah_backup"

mkdir -p "${BACKUP_DIR}"
cd "${APP_DIR}"

# 1. Aktifkan mode pemeliharaan singkat untuk membekukan upload/hapus selama snapshot
php artisan down --retry=60

# Pastikan aplikasi selalu kembali online meskipun terjadi error
trap 'php artisan up || true' EXIT

# 2. Backup database MySQL secara konsisten (InnoDB snapshot)
mysqldump \
  --single-transaction \
  --routines \
  --triggers \
  --default-character-set=utf8mb4 \
  -u "${DB_USER}" \
  "${DB_NAME}" | gzip > "${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz"

# 3. Backup direktori private storage (archives, ktm, avatars)
tar -czf "${BACKUP_DIR}/private_${TIMESTAMP}.tar.gz" -C "${APP_DIR}/storage/app" private

# 4. Catat checksum SHA-256 untuk validasi integritas
sha256sum "${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz" "${BACKUP_DIR}/private_${TIMESTAMP}.tar.gz" \
  > "${BACKUP_DIR}/checksum_${TIMESTAMP}.sha256"

# 5. Hapus backup lokal yang lebih tua dari 14 hari (salin berkala ke penyimpanan off-site)
find "${BACKUP_DIR}" -type f -mtime +14 -delete

php artisan up
trap - EXIT
echo "Backup selesai: ${TIMESTAMP}"
```

> Simpan kredensial `DB_USER` pada file `~/.my.cnf` berizin `chmod 600` agar password tidak tampil di daftar proses sistem.

#### Windows / Laragon (PowerShell)
```powershell
$timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$appDir = "C:\laragon\www\arsipkuliah"
$backupDir = "D:\Backups\arsipkuliah"
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null

Set-Location $appDir
php artisan down --retry=60
try {
    & "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe" `
        --single-transaction --routines --triggers --default-character-set=utf8mb4 `
        -u root arsipkuliah | Out-File -Encoding utf8 "$backupDir\db_$timestamp.sql"

    Compress-Archive -Path "$appDir\storage\app\private" `
        -DestinationPath "$backupDir\private_$timestamp.zip" -Force
} finally {
    php artisan up
}
```

---

### B. Prosedur Pemulihan (*Restore*)

Gunakan pasangan file backup dari **timestamp yang sama** (`db_<TIMESTAMP>.sql.gz` dan `private_<TIMESTAMP>.tar.gz`):

1. **Verifikasi integritas berkas backup dan aktifkan mode pemeliharaan:**
   ```bash
   cd /var/backups/arsipkuliah
   sha256sum -c checksum_<TIMESTAMP>.sha256

   cd /var/www/arsipkuliah
   php artisan down --retry=60
   ```

2. **Pulihkan database MySQL:**
   ```bash
   gunzip < /var/backups/arsipkuliah/db_<TIMESTAMP>.sql.gz | mysql -u arsipkuliah_user -p arsipkuliah
   ```

3. **Pulihkan direktori `storage/app/private`:**
   ```bash
   rm -rf /var/www/arsipkuliah/storage/app/private.old
   mv /var/www/arsipkuliah/storage/app/private /var/www/arsipkuliah/storage/app/private.old
   tar -xzf /var/backups/arsipkuliah/private_<TIMESTAMP>.tar.gz -C /var/www/arsipkuliah/storage/app
   sudo chown -R www-data:www-data /var/www/arsipkuliah/storage/app/private
   sudo chmod -R 775 /var/www/arsipkuliah/storage/app/private
   ```

4. **Segarkan cache Laravel:**
   ```bash
   cd /var/www/arsipkuliah
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. **Verifikasi Konsistensi Pasca-Restore sebelum membuka akses kembali:**
   - Jalankan pemeriksaan cepat untuk memastikan seluruh baris pada tabel `archives` (termasuk di Trash) memiliki berkas fisik di `storage/app/private` dan nilai `storage_quotas.used_bytes` cocok dengan total `file_size_bytes`:
     ```bash
     php artisan tinker --execute="
     \$missing = \App\Models\Archive::withTrashed()->get()->filter(fn(\$a) => !\Illuminate\Support\Facades\Storage::disk(\$a->storage_disk)->exists(\$a->file_path))->count();
     echo 'Missing physical files: ' . \$missing . PHP_EOL;
     "
     ```
   - Pastikan output `Missing physical files: 0`.
   - Aktifkan aplikasi kembali:
     ```bash
     php artisan up
     ```
   - Uji login Administrator, akses satu arsip sampel, serta unduhan melalui browser; jika semua normal, hapus folder sementara `storage/app/private.old`.
