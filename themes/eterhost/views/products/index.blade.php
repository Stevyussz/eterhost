@php
    $appName = config('app.name', 'EterHost');
    $strikePct = max(0, min(60, (int) theme('strike_price_percent', 25)));
    $isPrivateCategory = str_contains(strtolower($category->name . ' ' . $category->slug), 'pro')
        || str_contains(strtolower($category->name . ' ' . $category->slug), 'private')
        || str_contains(strtolower($category->name . ' ' . $category->slug), 'dedicated');

    $formatIdr = function ($priceObj) {
        if (!$priceObj || !$priceObj->available) {
            return null;
        }
        $code = strtoupper((string) ($priceObj->currency->code ?? ''));
        if ($code === 'IDR') {
            return 'Rp ' . number_format((float) $priceObj->price, 0, ',', '.');
        }
        return (string) $priceObj->formatted->price;
    };

    $calcStrikePrice = function ($priceObj) use ($strikePct) {
        if ($strikePct <= 0 || !$priceObj || !$priceObj->available || $priceObj->is_free) {
            return null;
        }
        $amount = (float) $priceObj->price;
        if ($amount <= 0) {
            return null;
        }
        $raw = $amount / (1 - ($strikePct / 100));
        $code = strtoupper((string) ($priceObj->currency->code ?? ''));
        if ($code === 'IDR') {
            $rounded = ceil($raw / 1000) * 1000;
            return 'Rp ' . number_format($rounded, 0, ',', '.');
        }
        return number_format($raw, 2);
    };

    $detectSprite = function ($name) {
        $lower = strtolower((string) $name);
        if (str_contains($lower, 'netherite') || str_contains($lower, 'obsidian') || preg_match('/\b16\s*gb\b/', $lower)) return 'netherite';
        if (str_contains($lower, 'diamond') || preg_match('/\b(8|12)\s*gb\b/', $lower)) return 'diamond';
        if (str_contains($lower, 'gold') || str_contains($lower, 'emas') || preg_match('/\b(4|6)\s*gb\b/', $lower)) return 'gold';
        if (str_contains($lower, 'iron') || str_contains($lower, 'besi') || preg_match('/\b2\s*gb\b/', $lower)) return 'iron';
        if (str_contains($lower, 'copper') || str_contains($lower, 'starter') || preg_match('/\b1\s*gb\b/', $lower)) return 'copper';
        return 'crimsonBlock';
    };

    $detectAudienceTag = function ($name) use ($isPrivateCategory) {
        $lower = strtolower((string) $name);
        if (str_contains($lower, 'netherite') || preg_match('/\b16\s*gb\b/', $lower)) return $isPrivateCategory ? 'Performa penuh untuk komunitas besar' : 'Modpack berat & komunitas besar';
        if (preg_match('/\b12\s*gb\b/', $lower)) return $isPrivateCategory ? 'Tenaga ekstra untuk 50+ pemain' : 'Komunitas besar & modpack berat';
        if (str_contains($lower, 'diamond') || preg_match('/\b8\s*gb\b/', $lower)) return $isPrivateCategory ? 'Lancar jaya buat modpack berat 30+' : 'Cocok buat Modpack & 30+ pemain';
        if (preg_match('/\b6\s*gb\b/', $lower)) return $isPrivateCategory ? 'Ngebut buat modpack & 20+ pemain' : 'Nyaman buat SMP + Modpack ringan';
        if (str_contains($lower, 'gold') || preg_match('/\b4\s*gb\b/', $lower)) return 'Paling aman buat SMP 10-20 orang';
        if (str_contains($lower, 'iron') || preg_match('/\b2\s*gb\b/', $lower)) return 'Pas buat mabar 4-8 teman';
        if (str_contains($lower, 'copper') || preg_match('/\b1\s*gb\b/', $lower)) return 'Seru buat mabar 2-4 teman';
        return 'Aktivasi otomatis via QRIS';
    };

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Beranda',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => $category->name,
                'item' => route('category.show', ['category' => $category->slug]),
            ],
        ],
    ];

    $productSchemaItems = [];
    foreach ($products->values() as $idx => $prod) {
        $priceObj = $prod->price();
        $itemUrl = route('products.checkout', ['category' => $category->slug, 'product' => $prod->slug]);
        $productSchemaItems[] = [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'item' => [
                '@type' => 'Product',
                'name' => $prod->name . ' - ' . $category->name . ' ' . $appName,
                'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) ($prod->description ?: $prod->name)))),
                'url' => $itemUrl,
                'image' => $prod->image ? Storage::url($prod->image) : asset('images/eterhost/nether-og-banner.jpg'),
                'brand' => ['@type' => 'Brand', 'name' => $appName],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $itemUrl,
                    'priceCurrency' => strtoupper((string) ($priceObj->currency->code ?? 'IDR')),
                    'price' => $priceObj->available ? (string) ((float) $priceObj->price) : '0',
                    'availability' => ($prod->stock === null || $prod->stock > 0)
                        ? 'https://schema.org/InStock'
                        : 'https://schema.org/OutOfStock',
                ],
            ],
        ];
    }

    $itemListSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'Daftar Paket ' . $category->name . ' ' . $appName,
        'itemListElement' => $productSchemaItems,
    ];
@endphp

@push('seo-schema')
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @if (!empty($productSchemaItems))
        <script type="application/ld+json">{!! json_encode($itemListSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
@endpush

<div class="flex flex-col">
    {{-- Dedicated Packages Page Header + 1-Tap Category Switcher --}}
    <section class="nether-band py-9 sm:py-12">
        <div class="container space-y-6">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-5">
                <div class="space-y-2.5 max-w-2xl">
                    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-muted">
                        <a href="{{ route('home') }}" wire:navigate class="hover:text-[#F5BA26]">Beranda</a>
                        <span>/</span>
                        <span class="text-[#F5BA26]">{{ $category->name }}</span>
                    </nav>
                    <h1 class="px-title px-title-shadow text-3xl sm:text-4xl lg:text-5xl text-base">
                        {{ $category->name }}
                    </h1>
                    @if ($category->description)
                        <div class="prose dark:prose-invert prose-sm sm:prose-base max-w-none text-[#DECFC6] prose-p:my-0">
                            {!! $category->description !!}
                        </div>
                    @else
                        <p class="text-sm sm:text-base text-[#DECFC6]">
                            Pilih kapasitas RAM sesuai jumlah pemain. Semua paket sudah termasuk Panel Kontrol, Auto-Backup, bebas ganti Java/Bedrock, dan QRIS otomatis.
                        </p>
                    @endif
                </div>

                <div class="shrink-0">
                    <a href="{{ route('home') }}#kalkulator-ram" class="px-btn px-btn-obsidian px-btn-sm w-full md:w-auto">
                        <x-pixel-icon name="ram" size="14" class="text-[#F5BA26]" />
                        <span>Bingung pilih RAM? Hitung dulu</span>
                    </a>
                </div>
            </div>

            {{-- 1-Tap Category Switcher (Realm Mabar <-> Realm Pro) --}}
            @if ($categories->count() > 1)
                <div class="flex flex-wrap items-center gap-3 pt-2" role="tablist" aria-label="Pilih kategori hosting">
                    @foreach ($categories as $ccategory)
                        @php
                            $isActiveCat = $category->id == $ccategory->id;
                            $catIsPrivate = str_contains(strtolower($ccategory->name . ' ' . $ccategory->slug), 'pro')
                                || str_contains(strtolower($ccategory->name . ' ' . $ccategory->slug), 'private')
                                || str_contains(strtolower($ccategory->name . ' ' . $ccategory->slug), 'dedicated');
                        @endphp
                        <a href="{{ route('category.show', ['category' => $ccategory->slug]) }}" wire:navigate
                            aria-current="{{ $isActiveCat ? 'page' : 'false' }}"
                            class="px-slot px-4 py-2.5 text-sm font-bold inline-flex items-center gap-2.5 {{ $isActiveCat ? 'is-selected text-[#F5BA26]' : 'text-base' }}">
                            <x-pixel-sprite :name="$catIsPrivate ? 'netherite' : 'gold'" size="20" />
                            <span>{{ $ccategory->name }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div class="container mt-8 sm:mt-10 space-y-8">
        {{-- Compact Promo Banner --}}
        <x-promo-banner :compact="true" />

        {{-- Child Categories (if any) --}}
        @if (count($childCategories) >= 1)
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($childCategories as $childCategory)
                    <a href="{{ route('category.show', ['category' => $childCategory->slug]) }}" wire:navigate
                        class="px-panel hover-bob p-5 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            @if ($childCategory->image)
                                <img src="{{ Storage::url($childCategory->image) }}" alt="{{ $childCategory->name }}" class="size-10 object-cover shrink-0 bob-target">
                            @else
                                <x-pixel-sprite name="warpedBlock" size="34" class="shrink-0 bob-target" />
                            @endif
                            <h2 class="text-lg font-bold text-base">{{ $childCategory->name }}</h2>
                        </div>
                        @if(theme('show_category_description', true) && $childCategory->description)
                            <div class="prose dark:prose-invert prose-sm text-muted line-clamp-3">
                                {!! $childCategory->description !!}
                            </div>
                        @endif
                        <span class="mt-auto text-sm font-bold text-[#F5BA26] inline-flex items-center gap-1.5 pt-1">
                            <span>Lihat Paket</span>
                            <x-pixel-icon name="arrow-right" size="12" />
                        </span>
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Full-Width Clean Product Grid (Balanced 3+2 centered for 5 items, 4-col for 4 items) --}}
        @if ($products->isNotEmpty())
            @php
                $productCount = $products->count();
                $useCenteredFlex = $productCount === 5;
                $gridClasses = match (true) {
                    $useCenteredFlex => 'flex flex-wrap justify-center gap-6 items-stretch',
                    $productCount <= 2 => 'grid grid-cols-1 sm:grid-cols-2 gap-6 items-stretch',
                    $productCount === 3 || $productCount === 6 => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 items-stretch',
                    default => 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch',
                };
            @endphp
            <div class="{{ $gridClasses }}">
                @foreach ($products as $idx => $product)
                    @php
                        $priceObj = $product->price();
                        $formattedRp = $formatIdr($priceObj);
                        $strikeRp = $calcStrikePrice($priceObj);
                        $spriteName = $detectSprite($product->name);
                        $audienceTag = $detectAudienceTag($product->name);
                        $isFeatured = str_contains(strtolower($product->name), 'gold')
                            || ($isPrivateCategory && $idx === 0);
                    @endphp
                    <article class="{{ $isFeatured ? 'px-panel-gold' : 'px-panel' }} {{ $useCenteredFlex ? 'w-full sm:w-[calc(50%-0.75rem)] lg:w-[calc(33.333%-1rem)]' : '' }} hover-bob p-5 sm:p-6 flex flex-col justify-between relative">
                        @if ($isFeatured)
                            <div class="absolute -top-3.5 right-5">
                                <span class="px-chip px-chip-gold">
                                    <x-pixel-icon name="spark" size="11" />
                                    <span>{{ $isPrivateCategory ? 'Paling Laris' : 'Paling Populer' }}</span>
                                </span>
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center gap-3.5">
                                @if ($product->image)
                                    <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="size-11 object-cover shrink-0 bob-target">
                                @else
                                    <x-pixel-sprite :name="$spriteName" size="42" class="shrink-0 bob-target" />
                                @endif
                                <div class="min-w-0">
                                    <h2 class="text-xl font-extrabold text-base tracking-tight truncate">{{ $product->name }}</h2>
                                    @if ($product->stock === 0)
                                        <span class="block min-h-[2rem] text-xs font-semibold text-error leading-snug">Stok Habis</span>
                                    @else
                                        <span class="block min-h-[2rem] text-xs font-semibold text-[#2EB8B0] leading-snug">{{ $audienceTag }}</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Price Anchor (Strikethrough) + Final Price --}}
                            <div class="mt-4 py-3.5 border-y border-neutral space-y-1">
                                @if ($strikeRp)
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs text-muted line-through tabular">{{ $strikeRp }}</span>
                                        <span class="px-1.5 py-0.5 text-[10px] font-bold bg-[#881B22] text-[#FFF7EE] tracking-wide">
                                            HEMAT {{ $strikePct }}%
                                        </span>
                                    </div>
                                @endif
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-mono text-2xl font-bold tabular tracking-tight text-[#F5BA26]">
                                        {{ $formattedRp ?? $priceObj->formatted->price }}
                                    </span>
                                    @if ($priceObj->plan && $priceObj->plan->type === 'recurring')
                                        <span class="text-xs font-medium text-muted">
                                            / {{ $priceObj->plan->billing_period > 1 ? $priceObj->plan->billing_period . ' ' : '' }}{{ trans_choice(__('services.billing_cycles.' . $priceObj->plan->billing_unit), $priceObj->plan->billing_period) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if ($product->description)
                                <div class="mt-4 prose dark:prose-invert prose-sm max-w-none text-[#D8C7BD] prose-ul:my-0 prose-ul:pl-4 prose-li:my-2 prose-strong:text-base">
                                    {!! $product->description !!}
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 pt-2">
                            @if($product->stock !== 0 && $priceObj->available)
                                <a href="{{ route('products.checkout', ['category' => $product->category, 'product' => $product->slug]) }}"
                                    wire:navigate class="px-btn {{ $isFeatured ? 'px-btn-gold' : 'px-btn-crimson' }} w-full">
                                    <span>Pilih {{ $product->name }}</span>
                                    <x-pixel-icon name="arrow-right" size="12" />
                                </a>
                            @else
                                <a href="{{ route('products.show', ['category' => $product->category, 'product' => $product->slug]) }}"
                                    wire:navigate class="px-btn px-btn-obsidian w-full">
                                    <span>{{ __('common.button.view') }}</span>
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @elseif (count($childCategories) === 0)
            <div class="px-panel p-8 text-center text-muted text-sm">
                Belum ada produk aktif di kategori ini.
            </div>
        @endif

        {{-- Beginner Guarantee Footer Strip --}}
        <div class="px-flat p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm text-[#DECFC6]">
            <span>
                <strong class="text-base">Semua paket sudah termasuk:</strong> Auto-Backup world, 1-Klik Panel Kontrol, Gratis Bantuan Setup Plugin &amp; Pindah World, Garansi 24 Jam, dan bonus Voucher EterShop.
            </span>
            <span class="px-chip px-chip-warped shrink-0 w-fit">World Aman 7 Hari</span>
        </div>
    </div>
</div>
