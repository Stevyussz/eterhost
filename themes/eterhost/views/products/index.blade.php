@php
    $appName = config('app.name', 'EterHost');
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

    $detectSprite = function ($name) {
        $lower = strtolower((string) $name);
        if (str_contains($lower, 'netherite') || str_contains($lower, 'obsidian')) return 'netherite';
        if (str_contains($lower, 'diamond')) return 'diamond';
        if (str_contains($lower, 'gold') || str_contains($lower, 'emas')) return 'gold';
        if (str_contains($lower, 'iron') || str_contains($lower, 'besi')) return 'iron';
        return 'crimsonBlock';
    };

    $detectAudienceTag = function ($name) {
        $lower = strtolower((string) $name);
        if (str_contains($lower, 'iron') || str_contains($lower, '2 gb') || str_contains($lower, '2gb')) return 'Pas buat mabar 2-8 temen';
        if (str_contains($lower, 'gold') || str_contains($lower, '4 gb') || str_contains($lower, '4gb')) return 'Paling aman buat SMP 10-20 orang';
        if (str_contains($lower, 'diamond') || str_contains($lower, '8 gb') || str_contains($lower, '8gb')) return 'Cocok buat Modpack & 30+ pemain';
        if (str_contains($lower, 'netherite') || str_contains($lower, '16 gb') || str_contains($lower, '16gb')) return 'Modpack berat & komunitas besar';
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
    {{-- Dedicated Packages Page Header --}}
    <section class="nether-band py-9 sm:py-12">
        <div class="container flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="space-y-2.5 max-w-2xl">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-muted">
                    <a href="{{ route('home') }}" wire:navigate class="hover:text-[#F5BA26]">Beranda</a>
                    <span>/</span>
                    <span class="text-[#F5BA26]">{{ $category->name }}</span>
                </nav>
                <h1 class="px-title px-title-shadow text-3xl sm:text-4xl lg:text-5xl text-base">
                    Paket {{ $category->name }}
                </h1>
                @if ($category->description)
                    <div class="prose dark:prose-invert prose-sm sm:prose-base max-w-none text-[#DECFC6] prose-p:my-0">
                        {!! $category->description !!}
                    </div>
                @else
                    <p class="text-sm sm:text-base text-[#DECFC6]">
                        Pilih kapasitas RAM sesuai jumlah pemain. Semua paket sudah termasuk Panel Kontrol, bebas ganti Java/Bedrock, dan pembayaran QRIS otomatis.
                    </p>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 shrink-0">
                <a href="{{ route('home') }}#kalkulator-ram" class="px-btn px-btn-obsidian px-btn-sm w-full sm:w-auto">
                    <x-pixel-icon name="ram" size="14" class="text-[#F5BA26]" />
                    <span>Bingung pilih RAM? Hitung dulu</span>
                </a>
            </div>
        </div>
    </section>

    <div class="container mt-8 sm:mt-10 space-y-8">
        {{-- Beginner Quick Tip Strip --}}
        <div class="px-flat p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm">
            <div class="flex items-start sm:items-center gap-2.5 text-[#DECFC6]">
                <x-pixel-icon name="spark" size="15" class="text-[#F5BA26] mt-0.5 sm:mt-0 shrink-0" />
                <span>
                    <strong class="text-base">Tips pemula:</strong>
                    Untuk mabar survival bareng 5-15 teman, paket <strong class="text-[#F5BA26]">Gold 4 GB</strong> sudah paling nyaman dan bebas lag. Bisa upgrade kapan saja tanpa reset world.
                </span>
            </div>
            <span class="px-chip px-chip-warped shrink-0 w-fit">QRIS Otomatis Aktif</span>
        </div>

        <div class="flex flex-col lg:grid lg:grid-cols-12 gap-6 items-start">
            @if ($categories->count() > 1)
                <aside class="w-full lg:col-span-3 flex flex-col gap-4 lg:sticky lg:top-24">
                    <div class="px-panel p-4 flex flex-col gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#F5BA26] px-1">Semua Kategori</span>
                        @foreach ($categories as $ccategory)
                            <a href="{{ route('category.show', ['category' => $ccategory->slug]) }}" wire:navigate
                                class="px-slot px-3 py-2.5 text-sm font-semibold flex items-center justify-between {{ $category->id == $ccategory->id ? 'is-selected text-[#F5BA26]' : 'text-base' }}">
                                <span class="truncate">{{ $ccategory->name }}</span>
                                <x-pixel-icon name="arrow-right" size="12" class="shrink-0" />
                            </a>
                        @endforeach
                    </div>
                </aside>
            @endif

            <div class="w-full {{ $categories->count() > 1 ? 'lg:col-span-9' : 'lg:col-span-12' }} flex flex-col gap-6">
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

                @if ($products->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $categories->count() > 1 ? 'xl:grid-cols-3' : 'lg:grid-cols-4' }} gap-6 items-stretch">
                        @foreach ($products as $product)
                            @php
                                $priceObj = $product->price();
                                $formattedRp = $formatIdr($priceObj);
                                $spriteName = $detectSprite($product->name);
                                $audienceTag = $detectAudienceTag($product->name);
                                $isGold = str_contains(strtolower($product->name), 'gold');
                            @endphp
                            <article class="{{ $isGold ? 'px-panel-gold' : 'px-panel' }} hover-bob p-5 sm:p-6 flex flex-col justify-between relative">
                                @if ($isGold)
                                    <div class="absolute -top-3.5 right-5">
                                        <span class="px-chip px-chip-gold">
                                            <x-pixel-icon name="spark" size="11" />
                                            <span>Paling Populer</span>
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

                                    <div class="mt-5 py-3.5 border-y border-neutral flex items-baseline justify-between gap-2">
                                        <span class="font-mono text-2xl font-bold tabular tracking-tight text-[#F5BA26]">
                                            {{ $formattedRp ?? $priceObj->formatted->price }}
                                        </span>
                                        @if ($priceObj->plan && $priceObj->plan->type === 'recurring')
                                            <span class="text-xs font-medium text-muted">
                                                / {{ $priceObj->plan->billing_period > 1 ? $priceObj->plan->billing_period . ' ' : '' }}{{ trans_choice(__('services.billing_cycles.' . $priceObj->plan->billing_unit), $priceObj->plan->billing_period) }}
                                            </span>
                                        @endif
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
                                            wire:navigate class="px-btn {{ $isGold ? 'px-btn-gold' : 'px-btn-crimson' }} w-full">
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
            </div>
        </div>
    </div>
</div>
