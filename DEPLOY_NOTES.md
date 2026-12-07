# DEPLOY_NOTES.md — Panduan Instalasi & Arsitektur EterHost (Paymenter v1)

Dokumen ini adalah panduan handover teknis menyeluruh bagi developer untuk memasang dan mengoperasikan **EterHost** (platform hosting server Minecraft oleh ekosistem **EterShop**) di VPS produksi (**Ubuntu 24.04 LTS + Caddy + PHP 8.3 FPM + MariaDB + Redis + Pterodactyl Panel**).

> **Prinsip Arsitektur (Aman Update Core):**
> **0 file core Paymenter di `app/` dimodifikasi.** Seluruh tampilan UI/UX terisolasi di `themes/eterhost/`, seluruh modul bisnis tambahan berada di `extensions/`, paket integrasi panel berada di `pterodactyl-sso-addon/`, dan aset visual resmi di `public/images/eterhost/`.
>
> Remote Git sudah dikonfigurasi dengan `origin` (`Stevyussz/eterhost`) dan `upstream` (`Paymenter/Paymenter`) agar update core Paymenter di masa depan dapat ditarik tanpa konflik.

---

## 1. Ringkasan Modul Custom dalam Repository

### A. Custom Theme (`themes/eterhost/`) & Aset Resmi (`public/images/eterhost/`)
- `themes/eterhost/theme.php` — Preset warna *Nether Pixel Edition* (Polished Blackstone `#150F13`, Crimson Nylium `#881B22`, Nether Gold `#F5BA26`, Warped Teal `#18827E`), link Pterodactyl, EterShop, dan tautan sosial resmi (`@Etershop.eu`, `@Eterpedia.mc`, Threads `@Eterpedia.mc`).
- `themes/eterhost/vite.config.js` & `css/app.css` — Vite 8 + Tailwind CSS v4 (output ke `public/eterhost/`), geometri pixel 0px bertakik (`.px-panel`, `.px-btn`, `.px-slot`, `.px-bar`), tipografi `Bricolage Grotesque` (headings), `Plus Jakarta Sans` (UI/body), `Pixelify Sans` (brand wordmark), dan `JetBrains Mono` (harga/RAM/IP).
- `themes/eterhost/views/layouts/app.blade.php` — Technical SEO lengkap (`canonical`, dynamic `meta description`, `noindex, follow` otomatis pada rute privat billing/auth, Open Graph + Twitter Card, JSON-LD `Organization` + `sameAs` + `WebSite`).
- `themes/eterhost/views/home.blade.php` — Landing page fokus: Hero + pulau Nether Portal transparan (`nether-hero-forge.png`), alur 3 langkah ramah pemula, entry katalog layanan, **Kalkulator RAM Interaktif + Segmented XP Bar**, ekosistem EterShop, dan FAQ (`FAQPage` JSON-LD).
- `themes/eterhost/views/products/{index,show,checkout}.blade.php` — Halaman paket khusus (`/products/{category}` dengan `BreadcrumbList` + `ItemList`/`Product`/`Offer` IDR JSON-LD), tips pemula, opsi konfigurasi server berbasis slot visual, dan Sticky Order Summary.
- `themes/eterhost/views/auth/{login,register,password/request}.blade.php`, `cart.blade.php`, `invoices/{index,show,widget}.blade.php`, `dashboard.blade.php`, `services/{widget,index,show}.blade.php`, `errors/404.blade.php`, dan `components/navigation/{index,footer}.blade.php` (+ Mobile Bottom Hotbar 4 slot).
- `public/images/eterhost/`:
  - `eterhost-logo.png` (`512x512` PNG transparan, Cloud + Server Rack + Amethyst Crystal)
  - `eterhost-favicon.png` (`64x64` PNG transparan)
  - `eterhost-avatar-social.png` (`512x512` avatar resmi siap pakai untuk Discord/IG/Threads/WA)
  - `nether-hero-forge.png` (pulau voxel transparan di Hero)
  - `nether-og-banner.jpg` (banner Open Graph & showcase bastion)
- `public/robots.txt` — Mengizinkan indexing halaman publik dan memblokir crawl rute privat (`/admin`, `/cart`, `/dashboard`, `/invoices`, `/services`, `/tickets`, `/login`, `/register`).

### B. Custom Payment Gateway (`extensions/Gateways/MidtransCoreQris/`)
- **Midtrans Core API Direct QRIS (`/v2/charge`)** — Menampilkan QRIS langsung di modal invoice tanpa redirect keluar ke Snap.
- Anti-duplicate charge (cache TTL di Redis selama QRIS belum kedaluwarsa), render PNG QRIS lokal via `endroid/qr-code`, countdown timer, tombol *Unduh Gambar QRIS*, dan polling status otomatis tiap 4 detik (`GET /extensions/midtrans-core-qris/status/{invoice}`).
- **Webhook Aman (`POST /extensions/midtrans-core-qris/webhook`)**: verifikasi signature **SHA-512** (`HTTP 403` jika invalid) + proteksi **idempotensi** agar callback ganda tidak menambah saldo/pembayaran dua kali.

### C. Custom Extensions Tambahan (`extensions/Others/`)
- `extensions/Others/PterodactylSso/` — **1-Click SSO** dari `billing.eterverse.my.id` ke `panel.eterverse.my.id` menggunakan token **HMAC-SHA256** (TTL 60 detik, single-use nonce 128-bit di Redis/Cache, `Referrer-Policy: no-referrer`, sanitasi anti open-redirect, dan blokir akun `root_admin`).
- `extensions/Others/EterHostAiHelper/` — Widget opsional diagnosa crash log Minecraft (maks 4.000 karakter, rate-limit `10 req/jam` per user, default nonaktif via `ETERHOST_AI_ENABLED=false`).

### D. Paket Drop-in Pterodactyl Panel (`pterodactyl-sso-addon/`)
- Berisi 2 file receiver SSO (`EterHostSsoController.php` + `config/eterhost_sso.php`) dan tema Nether siap pakai (`panel-theme/public/eterhost-panel.css` + `wrapper-head-snippet.blade.php`) agar halaman panel Pterodactyl seragam dengan EterHost tanpa perlu compile ulang React.

---

## 2. Prasyarat VPS Produksi

Pastikan VPS Ubuntu 24.04 LTS sudah memiliki:
- PHP `8.3` FPM (`php8.3-{cli,fpm,mysql,mbstring,xml,curl,zip,bcmath,gd,intl,redis}`)
- Composer `2.x` & Node.js `20.x` LTS (`npm`)
- MariaDB `10.11+` & Redis Server
- Caddy Web Server (HTTPS otomatis untuk `billing.eterverse.my.id` dan `panel.eterverse.my.id`)
- Pterodactyl Panel v1.11+ terpasang di `/var/www/pterodactyl` (opsional: di VPS terpisah juga didukung selama secret SSO sama)

---

## 3. Langkah Instalasi EterHost (Paymenter) di VPS

### Langkah 1: Clone Repository & Siapkan `.env`
```bash
sudo mkdir -p /var/www/paymenter
sudo chown -R $USER:$USER /var/www/paymenter
git clone https://github.com/Stevyussz/eterhost.git /var/www/paymenter
cd /var/www/paymenter

cp .env.example .env
```

Buat secret acak 64 karakter untuk 1-Click SSO (simpan nilai ini karena akan dipakai juga di `.env` Pterodactyl):
```bash
openssl rand -hex 32
```

Edit `/var/www/paymenter/.env` dan pastikan variabel inti berikut terisi benar:
```env
APP_NAME=EterHost
APP_ENV=production
APP_DEBUG=false
APP_URL=https://billing.eterverse.my.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=id

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=paymenter
DB_USERNAME=paymenter
DB_PASSWORD=ISI_PASSWORD_MARIADB_DISINI

CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# SMTP (Wajib agar email invoice & notifikasi akun berjalan lancar)
MAIL_MAILER=smtp
MAIL_HOST=ISI_SMTP_HOST
MAIL_PORT=587
MAIL_USERNAME=ISI_SMTP_USER
MAIL_PASSWORD=ISI_SMTP_PASS
MAIL_FROM_ADDRESS="billing@eterverse.my.id"
MAIL_FROM_NAME="EterHost"

# 1-Click SSO ke Pterodactyl Panel (secret harus SAMA dengan /var/www/pterodactyl/.env)
ETERHOST_PTERO_SSO_ENABLED=true
ETERHOST_PTERO_SSO_SECRET=TEMPEL_HASIL_OPENSSL_RAND_HEX_32_DISINI
ETERHOST_PTERO_PANEL_URL=https://panel.eterverse.my.id

# Opsional: Widget AI Diagnosa Crash Log Minecraft (default mati)
ETERHOST_AI_ENABLED=false
ETERHOST_AI_BASE_URL=https://ai.eterverse.my.id/v1
ETERHOST_AI_API_KEY=
ETERHOST_AI_MODEL=ag/gemini-3.8-flash-low
ETERHOST_AI_RATE_LIMIT_PER_HOUR=10
```

> **Penting:** Kredensial **Midtrans** (`Server Key`, `Client Key`, `Merchant ID`) dan **Pterodactyl API Key** TIDAK ditulis di kode maupun `.env` — keduanya disimpan terenkripsi melalui Admin Panel Filament.

### Langkah 2: Install Dependensi, Build Theme `eterhost` & Migrasi Database
```bash
cd /var/www/paymenter

# 1. Dependensi PHP produksi
composer install --no-dev --optimize-autoloader

# 2. Generate key (hanya saat instalasi pertama kali)
php artisan key:generate --force

# 3. Build aset frontend Custom Theme 'eterhost'
npm ci
npm run build eterhost

# 4. Migrasi database, symlink storage & buat akun admin pertama
php artisan migrate --force
php artisan storage:link
php artisan app:init

# 5. Optimasi cache produksi
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Set permission untuk PHP-FPM
sudo chown -R www-data:www-data /var/www/paymenter/storage /var/www/paymenter/bootstrap/cache /var/www/paymenter/public/eterhost
```

### Langkah 3: Queue Worker (Systemd) & Scheduler (Cron)
Provisioning server Pterodactyl dan pengiriman email berjalan melalui Redis Queue. Buat service systemd `/etc/systemd/system/paymenter-queue.service`:
```ini
[Unit]
Description=EterHost Paymenter Queue Worker
After=network.target redis-server.service mariadb.service

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=3
WorkingDirectory=/var/www/paymenter
ExecStart=/usr/bin/php /var/www/paymenter/artisan queue:work redis --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```
Aktifkan worker & cron:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now paymenter-queue
(sudo crontab -u www-data -l 2>/dev/null; echo "* * * * * php /var/www/paymenter/artisan schedule:run >> /dev/null 2>&1") | sudo crontab -u www-data -
```

### Langkah 4: Konfigurasi Caddy (`/etc/caddy/Caddyfile`)
```caddy
billing.eterverse.my.id {
    root * /var/www/paymenter/public
    encode zstd gzip
    php_fastcgi unix//run/php/php8.3-fpm.sock
    file_server
}
```
Reload Caddy: `sudo systemctl reload caddy`.

---

## 4. Konfigurasi Admin Panel Paymenter & Midtrans

1. **Aktifkan Theme `eterhost`**:
   - Login ke `https://billing.eterverse.my.id/admin` -> **Settings -> General**: pastikan `Company Name` = `EterHost`.
   - **Settings -> Theme**: pilih **`eterhost`**, cek `Game Panel URL` (`https://panel.eterverse.my.id`), `EterShop Main Store URL`, serta link sosial (`@Etershop.eu`, `@Eterpedia.mc`).
2. **Aktifkan Mata Uang `IDR`**:
   - **Admin -> Currencies**: buat/aktifkan `IDR` (`Rp `, format `1.000`) dan jadikan default currency (Midtrans QRIS hanya menerima `IDR`).
3. **Aktifkan Gateway `MidtransCoreQris`**:
   - **Admin -> Gateways -> Create**: pilih extension **`MidtransCoreQris`**.
   - Mulai dengan mode **`Sandbox`** untuk pengujian (ganti **`Production`** saat live), isi `Merchant ID`, `Client Key`, `Server Key`, pilih `QRIS Acquirer` (`gopay`), dan `Expiry Minutes` (`15`).
4. **Daftarkan Webhook Midtrans**:
   - Buka **Midtrans Dashboard -> Settings -> Configuration -> Payment Notification URL**, isi:
     ```text
     https://billing.eterverse.my.id/extensions/midtrans-core-qris/webhook
     ```
5. **Hubungkan Server Pterodactyl & Produk**:
   - **Admin -> Servers**: aktifkan extension **`Pterodactyl`**, isi URL `https://panel.eterverse.my.id` dan Application API Key (izin Read+Write untuk Users, Servers, Nodes, Locations, Nests, Eggs).
   - Buat 2 kategori ramah pemula: **`Server Mabar (Hemat)`** (`Copper 1 GB`, `Iron 2 GB`, `Gold 4 GB`, `Diamond 8 GB`, `Netherite 16 GB`) dan **`Server Private (1 Mesin Khusus)`** (`Private 6 GB`, `Private 8 GB`, `Private 12 GB`, `Private 16 GB`) + Configurable Options (Node SG/ID & Software/Egg).
   - Atur **Banner Promo** (`promo_banner_enabled`, `promo_badge_label`, `promo_banner_title`, `promo_banner_subtitle`) dan **Harga Coret Perbandingan** (`strike_price_percent`, default `25`, isi `0` untuk menyembunyikan) langsung dari **Admin -> Settings -> Theme -> `eterhost`**.
6. **Aktifkan Extension 1-Click SSO**:
   - **Admin -> Extensions**: aktifkan **`EterHost Pterodactyl 1-Click SSO`**.

---

## 5. Pasang 1-Click SSO & Tema Nether di Pterodactyl Panel (`/var/www/pterodactyl`)

Jalankan perintah berikut di VPS (panduan lengkap juga tersedia di `pterodactyl-sso-addon/README.md`):

```bash
cd /var/www/paymenter

# 1. Pasang 2 file receiver SSO
cp pterodactyl-sso-addon/config/eterhost_sso.php /var/www/pterodactyl/config/eterhost_sso.php
cp pterodactyl-sso-addon/app/Http/Controllers/Auth/EterHostSsoController.php /var/www/pterodactyl/app/Http/Controllers/Auth/EterHostSsoController.php

# 2. Pasang aset tema Nether & logo resmi EterHost di Panel
mkdir -p /var/www/pterodactyl/public/eterhost
cp pterodactyl-sso-addon/panel-theme/public/eterhost-panel.css /var/www/pterodactyl/public/eterhost/
cp public/images/eterhost/eterhost-logo.png /var/www/pterodactyl/public/eterhost/
cp public/images/eterhost/eterhost-favicon.png /var/www/pterodactyl/public/eterhost/
```

3. Tambahkan route di bagian bawah `/var/www/pterodactyl/routes/auth.php`:
```php
Route::get('/auth/eterhost-sso', [\Pterodactyl\Http\Controllers\Auth\EterHostSsoController::class, 'handle'])
    ->middleware(['web', 'throttle:30,1'])
    ->name('auth.eterhost-sso');
```
4. Tempel isi `pterodactyl-sso-addon/panel-theme/wrapper-head-snippet.blade.php` tepat sebelum `</head>` (dan tombol kembali ke Billing sebelum `</body>`) di `/var/www/pterodactyl/resources/views/templates/wrapper.blade.php`.
5. Tambahkan variabel berikut ke `/var/www/pterodactyl/.env` (secret harus **sama persis** dengan Paymenter):
```env
ETERHOST_PTERO_SSO_ENABLED=true
ETERHOST_PTERO_SSO_SECRET=TEMPEL_SECRET_YANG_SAMA_DISINI
ETERHOST_BILLING_URL=https://billing.eterverse.my.id
```
6. Rebuild cache Pterodactyl:
```bash
cd /var/www/pterodactyl && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

---

## 6. Checklist Verifikasi Sebelum Go-Live

1. Jalankan automated test suite di VPS/staging:
   ```bash
   DB_CONNECTION=sqlite DB_DATABASE=:memory: php vendor/bin/phpunit tests/Feature/EterHostExtensionsTest.php
   ```
   Pastikan seluruh `6 tests, 69 assertions` lulus.
2. Uji alur pembelian **End-to-End Sandbox**:
   - Buka `https://billing.eterverse.my.id` -> klik **Lihat Paket Hosting** -> pilih `Gold 4 GB` -> daftar akun dummy -> checkout -> klik **Bayar Sekarang** -> pastikan QRIS muncul.
   - Salin QR String / scan di **Midtrans Sandbox Simulator** (`https://simulator.sandbox.midtrans.com/qris/index`) -> bayar -> pastikan halaman invoice otomatis berubah jadi **Lunas** dalam <= 4 detik dan server terbuat di Pterodactyl.
   - Klik tombol **Buka Game Panel** dari Dashboard -> pastikan browser otomatis login 1-klik ke `panel.eterverse.my.id` dengan tema Nether EterHost.
3. Ganti mode `MidtransCoreQris` dari `Sandbox` ke `Production` dengan kredensial Live, lalu lakukan 1 transaksi QRIS asli bernilai kecil untuk memastikan settlement live berjalan mulus.

---

## 7. Perintah Update Setelah `git pull` di Masa Depan
```bash
cd /var/www/paymenter
git pull origin master
composer install --no-dev --optimize-autoloader
npm ci && npm run build eterhost
php artisan migrate --force
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```
