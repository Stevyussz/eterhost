@php
    $appName = config('app.name', 'EterHost');
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
    $ssoReady = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        && \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::isReady();
    $etershopUrl = trim((string) theme('etershop_url', 'https://eterverse.my.id'));
    $firstCategory = $categories->first();
    $packagesUrl = $firstCategory
        ? route('category.show', ['category' => $firstCategory->slug])
        : '#kategori-hosting';

    $formatRupiahAmount = function ($amount, $currencyObj = null) {
        if ($currencyObj && strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    };

    $calcCatalog = collect();
    $categoryCards = collect();

    foreach ($categories as $cat) {
        $catProducts = $cat->products()
            ->where('hidden', false)
            ->orderBy('sort')
            ->with(['plans.prices.currency'])
            ->get();

        $lowestPrice = null;
        $lowestCurrency = null;

        foreach ($catProducts as $prod) {
            $priceObj = $prod->price();
            if ($priceObj->available && !$priceObj->is_free) {
                $val = (float) $priceObj->price;
                if ($lowestPrice === null || $val < $lowestPrice) {
                    $lowestPrice = $val;
                    $lowestCurrency = $priceObj->currency;
                }
            }

            $text = ($prod->name ?? '') . ' ' . strip_tags((string) ($prod->description ?? ''));
            $gb = 0;
            if (preg_match('/(\d+)\s*GB/i', $text, $m)) {
                $gb = (int) $m[1];
            }
            $priceLabel = $priceObj->available
                ? ($priceObj->is_free ? 'Gratis' : (strtoupper((string) ($priceObj->currency->code ?? '')) === 'IDR' ? $formatRupiahAmount($priceObj->price, $priceObj->currency) : (string) $priceObj->formatted->price))
                : 'Hubungi Admin';

            $calcCatalog->push([
                'name' => $prod->name,
                'gb' => $gb,
                'price' => $priceLabel,
                'url' => route('products.checkout', ['category' => $cat->slug, 'product' => $prod->slug]),
            ]);
        }

        $categoryCards->push([
            'category' => $cat,
            'count' => $catProducts->count(),
            'names' => $catProducts->pluck('name')->take(4)->all(),
            'starting_price' => $lowestPrice !== null ? $formatRupiahAmount($lowestPrice, $lowestCurrency) : null,
            'url' => route('category.show', ['category' => $cat->slug]),
        ]);
    }

    $faqItems = [
        [
            'q' => 'Apakah halaman beli paket dan panel kontrol server itu berbeda?',
            'a' => $ssoReady
                ? 'Halaman toko dipakai untuk pilih paket, bayar QRIS, dan perpanjang server. Setelah lunas, cukup klik tombol Buka Panel di dashboard untuk masuk otomatis 1-klik ke Panel Kontrol Server tanpa perlu login ulang!'
                : 'Ya. Website ini dipakai untuk pilih paket, bayar QRIS, dan perpanjang server. Setelah lunas, akun Panel Kontrol Server otomatis dibuatkan dengan email yang sama. Kamu cukup cek email untuk atur password panel sekali saja, lalu bisa nyalakan server dan salin IP langsung dari panel.',
        ],
        [
            'q' => 'Bisa pasang plugin atau mod sendiri di server Minecraft?',
            'a' => 'Bisa banget. Setiap server mendapat akses penuh ke Panel Kontrol lengkap dengan File Manager & SFTP untuk upload plugin (.jar), mod Forge/Fabric, datapack, maupun world lokal kamu.',
        ],
        [
            'q' => 'Apakah bisa ganti versi Java atau mabar bareng Bedrock (HP/Console)?',
            'a' => 'Bisa. Kamu bisa pakai PaperMC, Purpur, Spigot, Forge, Fabric, hingga Bedrock Edition atau pasang plugin GeyserMC supaya pemain HP dan PC bisa mabar bareng dalam satu world.',
        ],
        [
            'q' => 'Kalau bayar pakai QRIS, apakah server langsung aktif otomatis?',
            'a' => 'Ya. Setelah scan QRIS berhasil lewat DANA, GoPay, OVO, ShopeePay, atau Mobile Banking, tagihan otomatis lunas dan server langsung dibuat otomatis oleh sistem dalam hitungan detik.',
        ],
        [
            'q' => 'Kalau nanti teman mabar makin ramai, bisa upgrade RAM tanpa reset world?',
            'a' => 'Bisa. Semua file world, konfigurasi plugin, dan data pemain tetap aman tersimpan di SSD NVMe saat kamu upgrade paket RAM kapan pun dibutuhkan.',
        ],
    ];

    $faqSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => collect($faqItems)->map(fn ($item) => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['a'],
            ],
        ])->values()->all(),
    ];
@endphp

@push('seo-schema')
    <script type="application/ld+json">{!! json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

<div class="flex flex-col">
    {{-- =======================================================================
         1. NETHER HERO BAND (Mobile-Perfected + Floating Transparent Portal Island)
         ======================================================================= --}}
    <section class="nether-band pt-8 pb-12 sm:py-12 lg:py-16 overflow-hidden" aria-labelledby="hero-heading">
        <div class="container">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                {{-- Hero Left --}}
                <div class="lg:col-span-7 space-y-5 sm:space-y-6">
                    <h1 id="hero-heading" class="px-title px-title-shadow text-[34px] sm:text-5xl lg:text-[54px] text-base">
                        Server Minecraft anti-lag, <span class="text-[#F5BA26]">siap mabar</span> dalam hitungan detik.
                    </h1>

                    <div class="text-[15px] sm:text-[17px] text-[#DECFC6] max-w-xl leading-relaxed prose dark:prose-invert prose-p:my-0">
                        {!! Str::markdown(
                            theme('home_page_text', 'Server Minecraft NVMe Gen4 berkecepatan tinggi dengan node Singapore & Indonesia, aktivasi otomatis di bawah 30 detik, dan pembayaran QRIS instan.'),
                            ['html_input' => 'strip', 'allow_unsafe_links' => false]
                        ) !!}
                    </div>

                    {{-- Responsive Symmetrical CTAs --}}
                    <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-3 pt-1">
                        <a href="{{ $packagesUrl }}" wire:navigate class="px-btn px-btn-crimson sm:px-6 w-full sm:w-auto">
                            <x-pixel-icon name="server" size="16" />
                            <span>Lihat Paket Hosting</span>
                            <x-pixel-icon name="arrow-right" size="13" />
                        </a>
                        <a href="#kalkulator-ram" class="px-btn px-btn-warped sm:px-5 w-full sm:w-auto">
                            <x-pixel-icon name="ram" size="16" />
                            <span>Hitung RAM Dulu</span>
                        </a>
                        <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer"
                            class="text-sm font-semibold text-[#F5BA26] hover:underline inline-flex items-center justify-center sm:justify-start gap-1.5 py-2 sm:px-2">
                            <span>Sudah punya server? Buka Panel</span>
                            <x-pixel-icon name="external" size="11" />
                        </a>
                    </div>

                    {{-- Clean Borderless Perk Row --}}
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-3.5 pt-5 border-t border-neutral/60">
                        <div class="flex items-start gap-2">
                            <x-pixel-icon name="bolt" size="15" class="text-[#F5BA26] mt-0.5" />
                            <div>
                                <dt class="text-[13px] sm:text-sm font-bold text-base leading-tight">Langsung Aktif</dt>
                                <dd class="text-xs text-muted mt-0.5">Otomatis setelah QRIS</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <x-pixel-icon name="flame" size="15" class="text-[#EA5945] mt-0.5" />
                            <div>
                                <dt class="text-[13px] sm:text-sm font-bold text-base leading-tight">NVMe Gen4</dt>
                                <dd class="text-xs text-muted mt-0.5">Load chunk ngebut</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <x-pixel-icon name="globe" size="15" class="text-[#2EB8B0] mt-0.5" />
                            <div>
                                <dt class="text-[13px] sm:text-sm font-bold text-base leading-tight">Node SG &amp; ID</dt>
                                <dd class="text-xs text-muted mt-0.5">Ping lokal rendah</dd>
                            </div>
                        </div>
                        <div class="flex items-start gap-2">
                            <x-pixel-icon name="shield" size="15" class="text-[#F5BA26] mt-0.5" />
                            <div>
                                <dt class="text-[13px] sm:text-sm font-bold text-base leading-tight">Java &amp; Bedrock</dt>
                                <dd class="text-xs text-muted mt-0.5">Support PC &amp; HP</dd>
                            </div>
                        </div>
                    </dl>
                </div>

                {{-- Hero Right: Pure Floating Transparent Nether Island --}}
                <div class="lg:col-span-5 relative flex flex-col items-center justify-center pt-2 lg:py-2">
                    <div aria-hidden="true"
                        class="pointer-events-none absolute inset-0 m-auto w-56 h-56 sm:w-80 sm:h-80 rounded-full opacity-40 blur-3xl"
                        style="background: radial-gradient(circle, rgb(168 85 247 / 0.45) 0%, rgb(234 89 69 / 0.22) 52%, transparent 74%);">
                    </div>

                    <img
                        src="{{ asset('images/eterhost/nether-hero-forge.png') }}"
                        alt="Pulau melayang voxel Minecraft Nether Portal Server Forge EterHost"
                        width="749"
                        height="821"
                        loading="eager"
                        class="relative z-10 w-full max-w-[250px] sm:max-w-[350px] lg:max-w-[420px] h-auto object-contain select-none eh-float-island"
                    />

                    <div aria-hidden="true"
                        class="w-36 sm:w-52 h-3.5 sm:h-4 mt-1 rounded-full bg-black/70 blur-md eh-island-shadow">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="container space-y-16 sm:space-y-20 pt-12 sm:pt-16">
        {{-- =====================================================================
             2. 3 LANGKAH GAMPANG MULAI MABAR (Ramah Buyer Awam / Pertama Kali)
             ===================================================================== --}}
        <section aria-labelledby="steps-heading" class="space-y-6">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26] flex items-center gap-2">
                    <x-pixel-icon name="spark" size="13" />
                    <span>Gampang untuk Pemula</span>
                </p>
                <h2 id="steps-heading" class="px-title text-2xl sm:text-3xl text-base mt-1.5">
                    Baru Pertama Kali Sewa Server? Cuma 3 Langkah
                </h2>
            </div>

            <ol class="grid grid-cols-1 md:grid-cols-3 gap-5 sm:gap-6">
                <li class="px-flat p-5 sm:p-6 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="px-chip px-chip-gold font-mono">01</span>
                        <x-pixel-sprite name="gold" size="28" />
                    </div>
                    <h3 class="text-lg font-bold text-base">Pilih Paket atau Hitung RAM</h3>
                    <p class="text-sm text-[#D8C7BD] leading-relaxed">
                        Bingung pilih RAM? Pakai kalkulator di bawah atau pilih paket di halaman katalog sesuai jumlah teman mabar kamu.
                    </p>
                </li>
                <li class="px-flat p-5 sm:p-6 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="px-chip px-chip-crimson font-mono">02</span>
                        <x-pixel-icon name="qris" size="24" class="text-[#F5BA26]" />
                    </div>
                    <h3 class="text-lg font-bold text-base">Scan QRIS, Langsung Lunas</h3>
                    <p class="text-sm text-[#D8C7BD] leading-relaxed">
                        Bayar lewat DANA, GoPay, OVO, ShopeePay, atau mobile banking. Tidak perlu kirim bukti transfer ke admin.
                    </p>
                </li>
                <li class="px-flat p-5 sm:p-6 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="px-chip px-chip-warped font-mono">03</span>
                        <x-pixel-sprite name="netherPortal" size="28" />
                    </div>
                    <h3 class="text-lg font-bold text-base">Buka Panel &amp; Salin IP Server</h3>
                    <p class="text-sm text-[#D8C7BD] leading-relaxed">
                        Akun Panel Kontrol otomatis dibuat dengan email kamu. Atur password sekali lewat email, salin IP, lalu langsung mabar!
                    </p>
                </li>
            </ol>
        </section>

        {{-- =====================================================================
             3. ENTRY KATALOG LAYANAN (Link ke Halaman Paket Khusus, Bukan Dump Kartu)
             ===================================================================== --}}
        @if ($categoryCards->isNotEmpty())
            <section id="kategori-hosting" class="scroll-mt-24 space-y-6" aria-labelledby="kategori-heading">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#EA5945] flex items-center gap-2">
                            <x-pixel-icon name="chest" size="14" />
                            <span>Katalog Layanan</span>
                        </p>
                        <h2 id="kategori-heading" class="px-title text-2xl sm:text-3xl text-base mt-1.5">
                            Siap Pilih Paket Server Minecraft?
                        </h2>
                    </div>
                    <a href="{{ $packagesUrl }}" wire:navigate class="text-sm font-bold text-[#F5BA26] hover:underline inline-flex items-center gap-1.5">
                        <span>Buka semua paket</span>
                        <x-pixel-icon name="arrow-right" size="12" />
                    </a>
                </div>

                <div class="grid grid-cols-1 {{ $categoryCards->count() > 1 ? 'md:grid-cols-2' : '' }} gap-6">
                    @foreach ($categoryCards as $entry)
                        @php $cat = $entry['category']; @endphp
                        <div class="px-panel-gold p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                            <div class="space-y-3 max-w-2xl">
                                <div class="flex items-center gap-3.5">
                                    @if ($cat->image)
                                        <img src="{{ Storage::url($cat->image) }}" alt="{{ $cat->name }}" class="w-12 h-12 object-cover shrink-0">
                                    @else
                                        <div class="flex items-center gap-1.5 shrink-0" aria-hidden="true">
                                            <x-pixel-sprite name="iron" size="28" />
                                            <x-pixel-sprite name="gold" size="28" />
                                            <x-pixel-sprite name="diamond" size="28" />
                                            <x-pixel-sprite name="netherite" size="28" />
                                        </div>
                                    @endif
                                    <div>
                                        <h3 class="text-xl sm:text-2xl font-extrabold text-base">{{ $cat->name }}</h3>
                                        @if ($entry['starting_price'])
                                            <p class="text-sm text-muted">
                                                Mulai <strong class="font-mono text-[#F5BA26]">{{ $entry['starting_price'] }}</strong> / bulan
                                                @if ($entry['count'] > 0)
                                                    &middot; {{ $entry['count'] }} pilihan tier
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                @if (theme('show_category_description', true) && $cat->description)
                                    <p class="text-sm text-[#D8C7BD] leading-relaxed">
                                        {{ html_entity_decode(strip_tags($cat->description), ENT_QUOTES, 'UTF-8') }}
                                    </p>
                                @endif

                                @if (!empty($entry['names']))
                                    <div class="flex flex-wrap gap-2 pt-1">
                                        @foreach ($entry['names'] as $tierLabel)
                                            <span class="px-chip">{{ $tierLabel }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="shrink-0">
                                <a href="{{ $entry['url'] }}" wire:navigate class="px-btn px-btn-gold w-full lg:w-auto px-6">
                                    <x-pixel-icon name="server" size="15" />
                                    <span>Lihat Daftar Paket</span>
                                    <x-pixel-icon name="arrow-right" size="13" />
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- =====================================================================
             4. INTERACTIVE RAM CALCULATOR (Mobile-First Grid & Crisp Typography)
             ===================================================================== --}}
        <section id="kalkulator-ram" class="scroll-mt-24" aria-labelledby="calc-heading"
            x-data="{
                players: 12,
                type: 'paper',
                catalog: @js($calcCatalog),
                get recommendedRam() {
                    let base = 2;
                    if (this.type === 'paper') {
                        if (this.players <= 8) base = 2;
                        else if (this.players <= 20) base = 4;
                        else if (this.players <= 45) base = 8;
                        else if (this.players <= 80) base = 12;
                        else base = 16;
                    } else if (this.type === 'mod_light') {
                        if (this.players <= 6) base = 4;
                        else if (this.players <= 15) base = 6;
                        else if (this.players <= 30) base = 8;
                        else if (this.players <= 60) base = 12;
                        else base = 16;
                    } else {
                        if (this.players <= 6) base = 8;
                        else if (this.players <= 15) base = 10;
                        else if (this.players <= 30) base = 12;
                        else base = 16;
                    }
                    return base;
                },
                get xpPercent() {
                    return Math.min(100, Math.round((this.recommendedRam / 16) * 100));
                },
                get tierName() {
                    const r = this.recommendedRam;
                    if (r <= 2) return 'Iron Tier (Starter)';
                    if (r <= 4) return 'Gold Tier (Populer SMP)';
                    if (r <= 8) return 'Diamond Tier (Modpack)';
                    return 'Netherite Tier (Komunitas)';
                },
                get typeLabel() {
                    if (this.type === 'paper') return 'Vanilla / PaperMC (Plugin)';
                    if (this.type === 'mod_light') return 'Modpack Ringan (20-80 Mod)';
                    return 'Modpack Berat (100+ Mod)';
                },
                get tipText() {
                    if (this.type === 'paper') return 'Paling pas buat mabar survival & pasang plugin populer. Ringan dan TPS tetap mulus 20.';
                    if (this.type === 'mod_light') return 'Cocok untuk Fabric/Forge seperti Create, Cobblemon, atau BetterMC Lite bersama teman.';
                    return 'Modpack besar seperti RLCraft atau All The Mods butuh RAM lega agar chunk load tanpa freeze.';
                },
                get matchedProduct() {
                    if (!this.catalog || !this.catalog.length) return null;
                    const sorted = [...this.catalog].filter(p => p.gb > 0).sort((a, b) => a.gb - b.gb);
                    return sorted.find(p => p.gb >= this.recommendedRam) || sorted[sorted.length - 1] || this.catalog[0];
                }
            }"
        >
            <div class="px-panel p-5 sm:p-8 space-y-6 sm:space-y-7">
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 border-b border-neutral">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-[#2EB8B0] flex items-center gap-2">
                            <x-pixel-icon name="ram" size="14" />
                            <span>Kalkulator Kebutuhan RAM</span>
                        </p>
                        <h2 id="calc-heading" class="px-title text-2xl sm:text-3xl text-base mt-1.5">
                            Bingung Pilih Berapa GB? Cek Rekomendasinya
                        </h2>
                    </div>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 shrink-0">
                        <button type="button" @click="players = 5; type = 'paper'"
                            class="px-slot px-3 py-2 text-xs font-semibold text-center whitespace-nowrap cursor-pointer"
                            :class="players <= 8 && type === 'paper' ? 'is-selected text-[#F5BA26]' : 'text-muted'">
                            Mabar 5 Orang
                        </button>
                        <button type="button" @click="players = 18; type = 'paper'"
                            class="px-slot px-3 py-2 text-xs font-semibold text-center whitespace-nowrap cursor-pointer"
                            :class="players > 8 && players <= 25 && type === 'paper' ? 'is-selected text-[#F5BA26]' : 'text-muted'">
                            SMP 20 Orang
                        </button>
                        <button type="button" @click="players = 20; type = 'mod_light'"
                            class="px-slot px-3 py-2 text-xs font-semibold text-center whitespace-nowrap cursor-pointer"
                            :class="type === 'mod_light' ? 'is-selected text-[#F5BA26]' : 'text-muted'">
                            Modpack Ringan
                        </button>
                        <button type="button" @click="players = 40; type = 'mod_heavy'"
                            class="px-slot px-3 py-2 text-xs font-semibold text-center whitespace-nowrap cursor-pointer"
                            :class="type === 'mod_heavy' ? 'is-selected text-[#F5BA26]' : 'text-muted'">
                            Modpack Berat
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 lg:gap-8 items-start">
                    {{-- Left Controls --}}
                    <div class="lg:col-span-7 space-y-6">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <label for="ram-player-slider" class="text-sm font-bold text-base">
                                    Perkiraan Pemain Online Bersamaan
                                </label>
                                <span class="px-chip px-chip-gold font-mono tabular" x-text="players + ' Pemain'"></span>
                            </div>
                            <input id="ram-player-slider" type="range" min="1" max="100" step="1" x-model.number="players"
                                class="w-full eh-slider cursor-pointer" aria-label="Jumlah pemain online bersamaan" />
                            <div class="flex justify-between text-xs font-mono text-muted">
                                <span>1</span><span>25</span><span>50</span><span>75</span><span>100+</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="text-sm font-bold text-base">Mau Main Mode Apa?</p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <button type="button" @click="type = 'paper'"
                                    :aria-pressed="type === 'paper'"
                                    class="px-slot p-3.5 sm:p-4 text-left cursor-pointer">
                                    <p class="text-sm font-bold text-base">Survival / Plugin</p>
                                    <p class="text-xs text-muted mt-1 leading-relaxed">Vanilla, PaperMC &amp; 10-30 plugin.</p>
                                </button>
                                <button type="button" @click="type = 'mod_light'"
                                    :aria-pressed="type === 'mod_light'"
                                    class="px-slot p-3.5 sm:p-4 text-left cursor-pointer">
                                    <p class="text-sm font-bold text-base">Modpack Ringan</p>
                                    <p class="text-xs text-muted mt-1 leading-relaxed">20-80 mod (Create, Cobblemon).</p>
                                </button>
                                <button type="button" @click="type = 'mod_heavy'"
                                    :aria-pressed="type === 'mod_heavy'"
                                    class="px-slot p-3.5 sm:p-4 text-left cursor-pointer">
                                    <p class="text-sm font-bold text-base">Modpack Berat</p>
                                    <p class="text-xs text-muted mt-1 leading-relaxed">100+ mod (RLCraft, ATM).</p>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Right Recommendation Output --}}
                    <div class="lg:col-span-5 border-t border-neutral pt-6 lg:border-t-0 lg:pt-0 lg:border-l lg:pl-8 space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Rekomendasi RAM</p>
                                <div class="flex items-baseline gap-2 mt-1">
                                    <span class="font-mono text-4xl sm:text-5xl font-extrabold tabular text-[#F5BA26]" x-text="recommendedRam"></span>
                                    <span class="text-2xl font-extrabold text-base" style="font-family: var(--font-display);">GB</span>
                                    <span class="font-mono text-xs text-muted">DDR4/DDR5</span>
                                </div>
                            </div>
                            <span class="px-chip px-chip-warped" x-text="tierName"></span>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs font-semibold text-muted">
                                <span>Level Kapasitas RAM</span>
                                <span class="font-mono text-[#F5BA26] tabular" x-text="xpPercent + '%'"></span>
                            </div>
                            <div class="px-bar" role="progressbar" :aria-valuenow="xpPercent" aria-valuemin="0" aria-valuemax="100">
                                <span :style="'width:' + xpPercent + '%'"></span>
                            </div>
                        </div>

                        <div class="space-y-2 border-y border-neutral py-3 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="text-muted">Kapasitas Pemain</span>
                                <span class="font-mono font-bold text-base" x-text="players + ' Player'"></span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-muted">Tipe Software</span>
                                <span class="font-semibold text-base text-right" x-text="typeLabel"></span>
                            </div>
                        </div>

                        <p class="text-xs text-[#D8C7BD] leading-relaxed" x-text="tipText"></p>

                        <template x-if="matchedProduct">
                            <a :href="matchedProduct.url" wire:navigate class="px-btn px-btn-gold w-full">
                                <span x-text="'Pesan ' + matchedProduct.name + ' (' + matchedProduct.price + ')'"></span>
                                <x-pixel-icon name="arrow-right" size="13" />
                            </a>
                        </template>
                        <template x-if="!matchedProduct">
                            <a href="{{ $packagesUrl }}" wire:navigate class="px-btn px-btn-gold w-full">
                                <span>Lihat Semua Paket Server</span>
                                <x-pixel-icon name="arrow-right" size="13" />
                            </a>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             5. NETHER INFRASTRUCTURE SHOWCASE (Open 2-Col Layout)
             ===================================================================== --}}
        <section aria-labelledby="infra-heading" class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
            <div class="lg:col-span-5">
                <img
                    src="{{ asset('images/eterhost/nether-og-banner.jpg') }}"
                    alt="Pemandangan jembatan bastion Nether Minecraft EterHost"
                    width="1200"
                    height="675"
                    loading="lazy"
                    class="w-full aspect-video object-cover block px-panel"
                />
            </div>
            <div class="lg:col-span-7 space-y-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#EA5945] flex items-center gap-2">
                        <x-pixel-icon name="flame" size="14" />
                        <span>Ekosistem Resmi EterShop</span>
                    </p>
                    <h2 id="infra-heading" class="px-title text-2xl sm:text-3xl lg:text-4xl text-base mt-1.5">
                        Dibangun Khusus untuk Pemain Minecraft Indonesia
                    </h2>
                    <p class="text-sm sm:text-base text-[#D8C7BD] mt-2.5 leading-relaxed">
                        EterHost adalah layanan hosting resmi dari keluarga EterShop. Fokus kami sederhana: world mabar tetap stabil, panel gampang dipahami pemula, dan pembayaran QRIS langsung aktif tanpa menunggu admin online.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6 pt-4 border-t border-neutral/70">
                    <div class="space-y-1.5">
                        <x-pixel-icon name="qris" size="18" class="text-[#F5BA26]" />
                        <h3 class="text-sm font-bold text-base">QRIS Tanpa Ribet</h3>
                        <p class="text-xs text-muted leading-relaxed">Scan dari DANA, GoPay, OVO, ShopeePay, atau mobile banking langsung lunas.</p>
                    </div>
                    <div class="space-y-1.5">
                        <x-pixel-icon name="panel" size="18" class="text-[#2EB8B0]" />
                        <h3 class="text-sm font-bold text-base">Panel Kontrol Simpel</h3>
                        <p class="text-xs text-muted leading-relaxed">Nyalakan server, salin IP, upload mod/plugin, dan backup world dari HP atau PC.</p>
                    </div>
                    <div class="space-y-1.5">
                        <x-pixel-icon name="shield" size="18" class="text-[#EA5945]" />
                        <h3 class="text-sm font-bold text-base">Bebas Ganti Versi</h3>
                        <p class="text-xs text-muted leading-relaxed">Pindah Paper, Purpur, Forge, Fabric, atau Bedrock kapan pun dibutuhkan.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- =====================================================================
             6. FAQ SECTION (Matches FAQPage JSON-LD 1:1)
             ===================================================================== --}}
        <section id="faq" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start" aria-labelledby="faq-heading">
            <div class="lg:col-span-4 space-y-3">
                <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26] flex items-center gap-2">
                    <x-pixel-icon name="book" size="14" />
                    <span>Pertanyaan Umum</span>
                </p>
                <h2 id="faq-heading" class="px-title text-2xl sm:text-3xl text-base">
                    FAQ Seputar Hosting Minecraft
                </h2>
                <p class="text-sm text-muted leading-relaxed">
                    Masih ragu soal cara login panel, pasang modpack, atau bayar QRIS? Cek jawaban cepat di samping atau hubungi kami di Client Area.
                </p>
                @if(!empty($etershopUrl))
                    <div class="pt-2">
                        <a href="{{ $etershopUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-obsidian px-btn-sm">
                            <x-pixel-icon name="chest" size="14" class="text-[#F5BA26]" />
                            <span>Lihat Produk EterShop Lainnya</span>
                            <x-pixel-icon name="external" size="11" />
                        </a>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-8 space-y-3" x-data="{ openFaq: 0 }">
                @foreach ($faqItems as $idx => $faq)
                    <div class="px-flat">
                        <button
                            type="button"
                            @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                            class="w-full p-4 sm:p-5 text-left flex items-center justify-between gap-4 cursor-pointer"
                            :aria-expanded="openFaq === {{ $idx }}"
                        >
                            <span class="text-sm sm:text-base font-bold text-base leading-snug">{{ $faq['q'] }}</span>
                            <x-pixel-icon name="chevron" size="13"
                                class="text-[#F5BA26] transition-transform duration-150 shrink-0"
                                x-bind:class="openFaq === {{ $idx }} ? 'rotate-180' : ''" />
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-collapse x-cloak class="px-4 sm:px-5 pb-4 sm:pb-5 text-sm text-[#D8C7BD] leading-relaxed border-t border-neutral pt-3.5">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {!! hook('pages.home') !!}
</div>
