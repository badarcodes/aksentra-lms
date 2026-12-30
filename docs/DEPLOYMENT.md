# Panduan Deployment Produksi AKSENTRA

Dokumen ini menjelaskan langkah-langkah deployment **AKSENTRA (Academic Management & Learning Management System)** ke server produksi.

## 1. Spesifikasi Minimum Server
- **PHP**: 8.3+ (disarankan 8.4/8.5) dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd`, `dom`
- **Database**: MySQL 8.0+ atau MariaDB 10.11+
- **Web Server**: Nginx (disarankan) atau Apache 2.4+ dengan HTTPS (SSL/TLS)
- **Node.js**: 20+ (hanya saat build aset Vite)
- **Composer**: 2.6+

## 2. Konfigurasi Lingkungan Produksi
1. Salin templat produksi:
   ```bash
   cp .env.production.example .env
   ```
2. Atur kredensial MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), `APP_URL=https://domain-anda.sch.id`, dan pastikan:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `SESSION_SECURE_COOKIE=true`
   - `SESSION_ENCRYPT=true`
3. Generate kunci aplikasi:
   ```bash
   php artisan key:generate --force
   ```

## 3. Instalasi & Build Produksi
Jalankan skrip [deploy.sh](../deploy.sh) atau perintah berikut:
```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 4. Hak Akses Direktori & Keamanan Berkas
- Pastikan web server mengarah ke direktori `public/` (bukan root proyek).
- Seluruh berkas LMS (materi, soal, pengumpulan tugas) disimpan pada disk privat `storage/app/private` dan hanya dilayani melalui controller terautentikasi.
- Atur izin direktori:
  ```bash
  chown -R www-data:www-data storage bootstrap/cache
  chmod -R 775 storage bootstrap/cache
  ```

## 5. Contoh Konfigurasi Nginx
```nginx
server {
    listen 443 ssl http2;
    server_name aksentra.sekolah.sch.id;
    root /var/www/aksentra-lms/public;
    index index.php;

    client_max_body_size 30M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 6. Scheduler, Queue & Backup
- **Cron Scheduler** (`crontab -e`):
  ```cron
  * * * * * cd /var/www/aksentra-lms && php artisan schedule:run >> /dev/null 2>&1
  ```
- **Backup Harian MySQL**:
  ```bash
  mysqldump -u aksentra_user -p aksentra_lms | gzip > /backups/aksentra_$(date +%F).sql.gz
  ```
