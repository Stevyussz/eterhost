# EterHost 1-Click SSO + Nether Theme Pack (Pterodactyl Panel Side)

Paket drop-in ringan ini mengubah **Pterodactyl Panel (`panel.eterverse.my.id`)** agar:
1. **1-Click SSO (Tanpa Login 2x)**: Pelanggan yang sudah login di `billing.eterverse.my.id` langsung masuk ke Panel Kontrol Server dalam 1 klik via token HMAC-SHA256 sekali pakai (60 detik).
2. **Tampilan Seragam EterHost Nether**: Mengubah tampilan biru-abu bawaan Pterodactyl menjadi tema **Polished Blackstone + Crimson Nylium + Nether Gold** lengkap dengan logo & favicon resmi EterHost + tombol kembali ke Billing tanpa merusak build React Pterodactyl.

---

## Bagian 1: Instalasi 1-Click SSO (`/var/www/pterodactyl`)

```bash
# 1. Buat secret acak 64 karakter (gunakan nilai yang SAMA persis di Paymenter .env dan Pterodactyl .env)
openssl rand -hex 32

# 2. Salin 2 file SSO ke instalasi Pterodactyl
cp pterodactyl-sso-addon/config/eterhost_sso.php /var/www/pterodactyl/config/eterhost_sso.php
cp pterodactyl-sso-addon/app/Http/Controllers/Auth/EterHostSsoController.php /var/www/pterodactyl/app/Http/Controllers/Auth/EterHostSsoController.php
```

3. Tambahkan route berikut di bagian bawah `/var/www/pterodactyl/routes/auth.php`:
```php
Route::get('/auth/eterhost-sso', [\Pterodactyl\Http\Controllers\Auth\EterHostSsoController::class, 'handle'])
    ->middleware(['web', 'throttle:30,1'])
    ->name('auth.eterhost-sso');
```

4. Tambahkan ke `/var/www/pterodactyl/.env` **dan** `/var/www/paymenter/.env`:
```env
ETERHOST_PTERO_SSO_ENABLED=true
ETERHOST_PTERO_SSO_SECRET=TEMPEL_HASIL_OPENSSL_RAND_HEX_32_DISINI
ETERHOST_PTERO_PANEL_URL=https://panel.eterverse.my.id
ETERHOST_BILLING_URL=https://billing.eterverse.my.id
```

---

## Bagian 2: Instalasi Tema Nether EterHost di Pterodactyl (Anti-Ribet Update)

```bash
# 1. Salin stylesheet & aset brand resmi EterHost ke folder public Pterodactyl
mkdir -p /var/www/pterodactyl/public/eterhost
cp pterodactyl-sso-addon/panel-theme/public/eterhost-panel.css /var/www/pterodactyl/public/eterhost/
cp public/images/eterhost/eterhost-logo.png /var/www/pterodactyl/public/eterhost/
cp public/images/eterhost/eterhost-favicon.png /var/www/pterodactyl/public/eterhost/
```

2. Buka `/var/www/pterodactyl/resources/views/templates/wrapper.blade.php`, lalu tempel isi dari `pterodactyl-sso-addon/panel-theme/wrapper-head-snippet.blade.php` tepat sebelum `</head>` (dan tombol kembali ke Billing sebelum `</body>`).

3. Bersihkan cache di kedua aplikasi:
```bash
cd /var/www/pterodactyl && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
cd /var/www/paymenter && php artisan optimize:clear && php artisan config:cache && php artisan route:cache
```

4. Aktifkan extension **EterHost Pterodactyl 1-Click SSO** di **Admin Panel Paymenter -> Extensions**.

---

## Bagian 3: Rekomendasi Upgrade Lanjutan (Opsional untuk Buyer Minecraft)
Jika ke depan ingin fitur tambahan **di dalam halaman server Pterodactyl** (seperti *1-Click Modrinth/CurseForge Mod Installer*, *Plugin Installer*, *Minecraft Version Changer*, dan *Subdomain Manager*), pasang **Blueprint Framework** (`blueprint.zip`) di `/var/www/pterodactyl` sehingga plugin ekosistem Pterodactyl bisa diinstal tanpa compile manual.
