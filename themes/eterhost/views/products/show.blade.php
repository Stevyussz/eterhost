@php
    $appName = config('app.name', 'EterHost');
    $strikePct = max(0, min(60, (int) theme('strike_price_percent', 25)));
    $priceObj = $product->price();
    $formattedRp = strtoupper((string) ($priceObj->currency->code ?? '')) === 'IDR'
        ? 'Rp ' . number_format((float) $priceObj->price, 0, ',', '.')
        : (string) $priceObj->formatted->price;

    $strikeRp = null;
    if ($strikePct > 0 && $priceObj->available && !$priceObj->is_free && (float) $priceObj->price > 0) {
        $rawAnchor = (float) $priceObj->price / (1 - ($strikePct / 100));
        $strikeRp = strtoupper((string) ($priceObj->currency->code ?? '')) === 'IDR'
            ? 'Rp ' . number_format(ceil($rawAnchor / 1000) * 1000, 0, ',', '.')
            : number_format($rawAnchor, 2);
    }

    $lower = strtolower((string) $product->name);
    $spriteName = (str_contains($lower, 'netherite') || preg_match('/\b16\s*gb\b/', $lower)) ? 'netherite'
        : ((str_contains($lower, 'diamond') || preg_match('/\b(8|12)\s*gb\b/', $lower)) ? 'diamond'
        : ((str_contains($lower, 'gold') || preg_match('/\b(4|6)\s*gb\b/', $lower)) ? 'gold'
        : ((str_contains($lower, 'iron') || preg_match('/\b2\s*gb\b/', $lower)) ? 'iron'
        : ((str_contains($lower, 'copper') || preg_match('/\b1\s*gb\b/', $lower)) ? 'copper' : 'crimsonBlock'))));

    $productSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name . ' - ' . $category->name . ' ' . $appName,
        'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->description ?: $product->name)))),
        'image' => $product->image ? Storage::url($product->image) : asset('images/eterhost/nether-og-banner.jpg'),
        'brand' => ['@type' => 'Brand', 'name' => $appName],
        'offers' => [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => strtoupper((string) ($priceObj->currency->code ?? 'IDR')),
            'price' => $priceObj->available ? (string) ((float) $priceObj->price) : '0',
            'availability' => ($product->stock === null || $product->stock > 0)
                ? 'https://schema.org/InStock'
                : 'https://schema.org/OutOfStock',
        ],
    ];
@endphp

@push('seo-schema')
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

<div class="container mt-10">
    <nav aria-label="Breadcrumb" class="mb-5 flex items-center gap-2 font-pixel text-xs text-muted">
        <a href="{{ route('home') }}" wire:navigate class="hover:text-[#F5BA26]">Beranda</a>
        <span>/</span>
        <a href="{{ route('category.show', ['category' => $category->slug]) }}" wire:navigate class="hover:text-[#F5BA26]">{{ $category->name }}</a>
        <span>/</span>
        <span class="text-[#F5BA26]">{{ $product->name }}</span>
    </nav>

    <div class="px-panel p-6 sm:p-8 grid md:grid-cols-12 gap-8 items-start">
        <div class="md:col-span-4 px-slot p-6 flex flex-col items-center justify-center gap-3 min-h-[220px]">
            @if ($product->image)
                <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="w-full max-h-60 object-contain">
            @else
                <x-pixel-sprite :name="$spriteName" size="88" />
                <span class="font-pixel text-xs text-muted">{{ $category->name }}</span>
            @endif
        </div>

        <div class="md:col-span-8 flex flex-col gap-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-chip">{{ $category->name }}</span>
                @if ($product->stock === 0)
                    <span class="px-chip px-chip-crimson">{{ __('product.out_of_stock', ['product' => $product->name]) }}</span>
                @else
                    <span class="px-chip px-chip-warped">Tersedia • Aktivasi Otomatis</span>
                @endif
            </div>

            <div>
                <h1 class="px-title text-3xl sm:text-4xl text-base">{{ $product->name }}</h1>
                @if ($strikeRp)
                    <div class="flex items-center gap-2 mt-3">
                        <span class="font-mono text-sm text-muted line-through tabular">{{ $strikeRp }}</span>
                        <span class="px-2 py-0.5 text-xs font-bold bg-[#881B22] text-[#FFF7EE]">HEMAT {{ $strikePct }}%</span>
                    </div>
                @endif
                <div class="flex items-baseline gap-2 {{ $strikeRp ? 'mt-1' : 'mt-3' }}">
                    <span class="font-mono text-3xl font-bold tabular tracking-tight text-[#F5BA26]">{{ $formattedRp }}</span>
                    @if ($priceObj->plan && $priceObj->plan->type === 'recurring')
                        <span class="font-pixel text-sm text-muted">
                            / {{ $priceObj->plan->billing_period > 1 ? $priceObj->plan->billing_period . ' ' : '' }}{{ trans_choice(__('services.billing_cycles.' . $priceObj->plan->billing_unit), $priceObj->plan->billing_period) }}
                        </span>
                    @endif
                </div>
            </div>

            <article class="prose dark:prose-invert max-w-none text-muted border-t border-neutral pt-4 prose-strong:text-base">
                {!! $product->description !!}
            </article>

            @if ($product->stock !== 0 && $priceObj->available)
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="{{ route('products.checkout', ['category' => $category, 'product' => $product->slug]) }}"
                        wire:navigate class="px-btn px-btn-gold text-base px-7">
                        <x-pixel-icon name="server" size="16" />
                        <span>Konfigurasi Server Sekarang</span>
                        <x-pixel-icon name="arrow-right" size="14" />
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
