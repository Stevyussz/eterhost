 # BLUEPRINT.md — EterHost (Minecraft Game Hosting Store)
  
    ## 1. Visi & Ringkasan Proyek
    **EterHost** adalah toko hosting server Minecraft modern berbasis **Paymenter v1** yang diintegrasikan dengan **Pterodactyl 
    Panel** dan **payment gateway Indonesia (QRIS, E-Wallet, Virtual Account)**.
  
    Fokus utama:
    1. **UX Top-Tier untuk Gamer Minecraft Indonesia:** Cepat, modern, dark-mode gaming aesthetic, kalkulator paket yang        
    membantu pemula, dan proses checkout QRIS instan tanpa ribet.                                                               
    2. **Performa Cepat (Anti-Lag):** Memanfaatkan Livewire, Redis (cache/session/queue), dan asset Vite teroptimasi.           
    3. **Arsitektur Bersih & Deploy-Ready:** Seluruh kustomisasi terisolasi di **Custom Theme (`themes/eterhost`)** dan **Custom
    Extensions (`extensions/`)** agar mudah di-deploy ke VPS produksi dan aman saat update core Paymenter.
  
    ---
  
    ## 2. Target Infrastruktur Produksi (Referensi VPS)
    Kode ini nanti akan di-deploy ke VPS Ubuntu 24.04 LTS dengan konfigurasi:
    - **Web Server:** Caddy (`billing.eterverse.my.id` -> PHP 8.3 FPM `public/index.php`)                                       
    - **Database:** MariaDB                                                                                                     
    - **Cache, Session, Queue:** Redis (`QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`)                  
    - **Game Control Panel:** Pterodactyl Panel (`panel.eterverse.my.id`) terhubung ke Paymenter via native Pterodactyl Server  
    Extension (Application API)
    - **AI Gateway (Opsional/Tambahan):** 9router OpenAI-compatible endpoint di `https://ai.eterverse.my.id/v1` (model default: 
    `ag/gemini-3.8-flash-low`)
  
    ---
  
    ## 3. Spesifikasi Custom Theme (`themes/eterhost`)
  
    Buat theme baru menggunakan generator resmi (`php artisan app:theme:create` dengan nama `eterhost`) atau struktur resmi di  
    `themes/eterhost/`.
  
    ### A. Identitas Visual & Design System
    - **Tema Dasar:** kamu seusaikan yang nyaman dan top ui ux sesuai minecraft (bukan template putih polos).
    - **Palet Warna:**                                                                                                          
      - Background utama: kamu sesuaikan dan jangan terlalu light
      - Surface / Card: sesuaikan jga           
      - Aksen Utama: seseuain jga
      - Status badges:sesuaiin
    - **Layout:** Mobile-first, responsive sempurna di HP (karena banyak pembeli Minecraft di Indonesia checkout lewat HP pakai 
    QRIS).
  
    ### B. Halaman & Fitur UX Wajib di `themes/eterhost`
    1. **Landing Page / Storefront (`home.blade.php`):**
       - **Hero Section:** Headline kuat + CTA langsung *"Pilih Paket Server"* & *"Hitung Kebutuhan RAM"*, plus badge keunggulan
       (*Instan Setup < 30 Detik, NVMe Gen4, Node Singapore/Indonesia, Anti-DDoS*).
       - **Kalkulator RAM Interaktif (Alpine.js — instan tanpa reload):**                                                       
         - Input slider jumlah pemain (misal `1 - 100+` player)
         - Pilihan tipe server: *Vanilla / PaperMC (Plugin)*, *Modpack Ringan*, *Modpack Berat (Forge/Fabric)*
         - Output otomatis merekomendasikan RAM minimal (misal `4 GB` / `8 GB`) beserta tombol langsung menuju paket kategori   
         yang sesuai.                                                                                                           
       - **Etalase Paket Minecraft:**                                                                                           
         - Kartu paket dengan nama tier menarik (misal *Iron, Gold, Diamond, Netherite*) atau rendering dinamis dari produk     
         kategori di database Paymenter.                                                                                        
         - Menampilkan ringkasan spek dengan jelas (RAM, CPU, NVMe Storage, Slot Backup/DB) dan harga dalam Rupiah (`Rp`) yang  
         rapi (pemisah ribuan titik).                                                                                           
       - **Section Fitur & FAQ:** Menjawab pertanyaan umum gamer (*"Bisa pasang plugin/mod sendiri?", "Bisa ganti versi Java?", 
       "Bayar pakai QRIS bisa?"*).
                                                                                                                                
    2. **Halaman Detail Produk & Checkout (`products/` & `cart/`):**
       - **Configurable Options UI yang Rapi:** Jadikan pilihan *Lokasi Node (Singapore/ID)*, *Software/Egg (PaperMC, Purpur,   
       Forge, Fabric, Bedrock)*, dan input *Nama Server* tampil sebagai tombol kartu / radio visual yang jelas (bukan dropdown  
       standar yang membosankan).
       - **Ringkasan Order Sticky:** Menampilkan rincian harga, kode promo/kupon, dan metode bayar secara jelas sebelum klik    
       *Checkout*.
                                                                                                                                
    3. **Halaman Invoice & Pembayaran QRIS (`invoices/show.blade.php`):**                                                       
       - Tampilkan status invoice dengan jelas, rincian item, dan tombol bayar yang menonjol.                                   
       - Untuk pembayaran QRIS/VA: tampilkan countdown batas waktu bayar dan **Livewire auto-polling (`wire:poll.4s`)** saat    
       status masih `pending`, sehingga begitu webhook lunas masuk, halaman otomatis berubah ke tampilan **"Pembayaran Berhasil!
       Server Anda Sedang Disiapkan"** + tombol menuju *Layanan Saya*.
  
    4. **Client Dashboard (`dashboard.blade.php` & `services/`):**                                                              
       - Kartu server aktif menampilkan nama server, status (*Active / Suspended*), tanggal jatuh tempo, tombol **"Buka Game    
       Panel"** (`panel.eterverse.my.id`), tombol **"Perpanjang / Upgrade"**, dan info cepat cara login ke panel.
  
    ---
  
    ## 4. Spesifikasi Custom Extensions (`extensions/`)
  
    Cek `app/Helpers/ExtensionHelper.php` dan struktur `extensions/` bawaan Paymenter v1 untuk memastikan signature method 100% 
    cocok dengan versi Paymenter di repo ini.
  
    ### Extension 1 (WAJIB): Indonesian Payment Gateway (`extensions/Gateways/...`)
    Buat minimal **1 gateway utama Indonesia** (pilih **Tripay** atau **Midtrans Snap/Core** — disarankan **Midtrans** atau     
    **Tripay** karena paling mudah QRIS + VA + E-Wallet di Indonesia; jika memungkinkan sediakan modul bersih untuk **Tripay**  
    dan/atau **Midtrans**).
  
    **Persyaratan Teknis Gateway Extension:**
    - **Admin Config (Filament Form):**                                                                                         
      - Mode (`Sandbox` / `Production`)                                                                                         
      - Kredensial API (`Merchant Code`, `API Key`, `Private Key` untuk Tripay — atau `Merchant ID`, `Client Key`, `Server Key` 
      untuk Midtrans)        PAKE MIDTRANS CORE API QRIS AJA PAYMENT GATEWAYNYA                                                                                                   
      - Pilihan Channel (misal QRIS, BCA VA, BRI VA, Mandiri VA, BNI VA, DANA/GoPay/ShopeePay/Alfamart)                         
    - **Alur Pembayaran (`pay()`):**                                                                                            
      - Membuat transaksi ke API gateway dengan nominal bulat Rupiah (`IDR`), `merchant_ref` unik mengacu pada ID Invoice, dan  
      `return_url` kembali ke halaman invoice.                                                                                  
      - Menampilkan halaman checkout atau redirect aman ke Snap/Tripay checkout URL (atau render QRIS langsung di halaman view  
      extension jika memakai Core API / Direct QRIS).                                                                           
    - **Keamanan Webhook / Callback (`webhook()`):**                                                                            
      - **WAJIB validasi signature kriptografi** (`hash_hmac('sha256', ...)` untuk `X-Callback-Signature` Tripay, atau          
      `hash('sha512', order_id . status_code . gross_amount . serverKey)` untuk Midtrans). Tolak dengan HTTP `403` jika         
      signature tidak valid!                                                                                                    
      - **Idempoten:** Cek agar callback ganda untuk transaksi yang sama tidak menambah pembayaran dua kali.                    
      - Panggil `ExtensionHelper::addPayment(...)` hanya jika status dari API/webhook terkonfirmasi `PAID` / `settlement` /     
      `capture`.                                                                                                                
                                                                                                                                
    ### Extension 2 (OPSIONAL / NILAI TAMBAH): AI Minecraft Assistant Widget (`extensions/Others/EterHostAiHelper`)             
    Jika waktu & struktur extension mendukung, buat widget bantuan ringan di halaman Client Area / Bantuan untuk diagnosa error 
    Minecraft atau saran pemilihan mod/plugin:                                                                                  
    - Menggunakan endpoint OpenAI-compatible dari `.env`:                                                                       
      - `ETERHOST_AI_ENABLED=false` (default false jika belum diisi)                                                            
      - `ETERHOST_AI_BASE_URL=https://ai.eterverse.my.id/v1`                                                                    
      - `ETERHOST_AI_API_KEY=`                                                                                                  
      - `ETERHOST_AI_MODEL=ag/gemini-3.8-flash-low`                                                                             
    - Ada rate limit per user (misal maksimal 10 request/jam) agar kuota AI tetap hemat.                                        
    - Jika user paste crash log singkat (maks 4000 karakter), AI memberikan analisa singkat berbahasa Indonesia tentang penyebab
    crash dan langkah perbaikannya.
  
    ---
  
    ## 5. Aturan Teknis & Deployment Readiness
    1. **Jangan Rusak Core:** Hindari edit langsung file inti di `app/` kecuali mendokumentasikan alasannya di
    `DEPLOY_NOTES.md`. Gunakan `themes/eterhost/` dan `extensions/`.
    2. **Git Cleanliness:** Pastikan `.gitignore` tidak mengecualikan `themes/eterhost` dan folder extension custom yang dibuat.
    3. **Environment Variables:** Tambahkan contoh variable baru apa pun ke `.env.example` (dengan nilai kosong/dummy, TANPA    
    secret asli).
    4. **Build & Test:**
       - `npm run build eterhost` harus berjalan tanpa error.
       - Tidak ada error PHP syntax (`php -l`) atau error Blade/Livewire saat merender halaman utama, katalog, invoice, dan     
       admin gateway settings.
       - Tulis `DEPLOY_NOTES.md` di root repo berisi:
         - Daftar file/folder yang dibuat
         - Perintah build & artisan yang perlu dijalankan saat deploy di VPS
         - Daftar env variable tambahan yang perlu diisi di VPS
         - Endpoint webhook URL yang harus didaftarkan di dashboard Tripay/Midtrans.
