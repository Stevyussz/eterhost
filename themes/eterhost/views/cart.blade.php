@php
    $formatMoney = function ($amount, $currencyObj) {
        if ($currencyObj && strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return null;
    };
@endphp

<div class="container mt-10">
    {{-- Step 2 Progress Header --}}
    <div class="mb-6 px-panel p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26]">Langkah 2 dari 2</p>
            <h1 class="px-title text-2xl sm:text-3xl text-base">Keranjang &amp; Pembayaran</h1>
        </div>
        <div class="flex flex-col sm:items-end gap-2 w-full sm:w-56">
            <div class="w-full space-y-1">
                <div class="flex justify-between text-xs font-semibold text-muted">
                    <span>Siap Bayar QRIS</span>
                    <span class="font-mono text-[#2EB8B0]">100%</span>
                </div>
                <div class="px-bar px-bar-warped" role="progressbar" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                    <span style="width: 100%"></span>
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-6 items-start">
        {{-- Cart Items --}}
        <div class="w-full lg:col-span-8 flex flex-col gap-4">
            @if (Cart::items()->count() === 0)
                <div class="px-panel p-10 text-center flex flex-col items-center gap-4">
                    <div class="px-slot size-16 grid place-items-center">
                        <x-pixel-sprite name="chest" size="42" />
                    </div>
                    <div>
                        <h2 class="font-pixel text-2xl font-bold text-base">{{ __('product.empty_cart') }}</h2>
                        <p class="text-sm text-muted mt-1">Pilih paket server Minecraft untuk mulai mabar bareng teman.</p>
                    </div>
                    @php $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first(); @endphp
                    <a href="{{ $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting' }}" wire:navigate class="px-btn px-btn-crimson">
                        <x-pixel-icon name="server" size="15" />
                        <span>Lihat Paket Server</span>
                    </a>
                </div>
            @endif

            @foreach (Cart::items() as $item)
                @php
                    $lineTotal = $item->price->total * $item->quantity;
                    $lineRp = $formatMoney($lineTotal, $item->price->currency ?? null);
                @endphp
                <div class="px-panel p-5 flex flex-col sm:flex-row justify-between gap-4">
                    <div class="flex flex-col gap-2 min-w-0">
                        <div class="flex items-center gap-3">
                            <x-pixel-sprite name="crimsonBlock" size="34" class="shrink-0" />
                            <div class="min-w-0">
                                <h2 class="text-lg font-bold text-base truncate" style="font-family: var(--font-sans);">{{ $item->product->name }}</h2>
                                <span class="text-xs font-medium text-muted">{{ $item->plan->name ?? '' }}</span>
                            </div>
                        </div>

                        @if (!empty($item->config_options))
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($item->config_options as $option)
                                    <span class="px-chip text-xs">
                                        <span class="text-muted">{{ $option['option_name'] }}:</span>
                                        <span>{{ $option['value_name'] }}</span>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-row sm:flex-col justify-between items-center sm:items-end gap-3 shrink-0 border-t sm:border-t-0 border-neutral pt-3 sm:pt-0">
                        <div class="text-left sm:text-right">
                            <div class="font-mono text-xl font-bold tabular text-[#F5BA26]">
                                {{ $lineRp ?? $item->price->format($lineTotal) }}
                            </div>
                            @if ($item->quantity > 1)
                                <div class="text-xs text-muted">({{ __('product.each', ['price' => $item->price]) }})</div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($item->product->allow_quantity == 'combined')
                                <div class="flex items-center gap-1 mr-1">
                                    <button type="button" wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})" class="px-btn px-btn-obsidian px-btn-sm !px-3">-</button>
                                    <span class="w-8 text-center font-pixel text-sm font-bold text-base">{{ $item->quantity }}</span>
                                    <button type="button" wire:click="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})" class="px-btn px-btn-obsidian px-btn-sm !px-3">+</button>
                                </div>
                            @endif

                            @if ($item->product->plans->count() > 1 || $item->product->configOptions->isNotEmpty() || !empty($item->checkout_config))
                                <a href="{{ route('products.checkout', [$item->product->category, $item->product, 'edit' => $item->id]) }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                                    {{ __('product.edit') }}
                                </a>
                            @endif

                            <button type="button" wire:click="removeProduct({{ $item->id }})" class="px-btn px-btn-crimson px-btn-sm">
                                <x-loading target="removeProduct({{ $item->id }})" />
                                <span wire:loading.remove wire:target="removeProduct({{ $item->id }})">{{ __('product.remove') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Sticky Order Summary & Coupon --}}
        <aside class="w-full lg:col-span-4 lg:sticky lg:top-24">
            @if (Cart::items()->count() > 0)
                <div class="px-panel-gold p-5 sm:p-6 flex flex-col gap-5">
                    <h2 class="font-pixel text-lg font-bold text-base border-b border-neutral pb-3">
                        {{ __('product.order_summary') }}
                    </h2>

                    {{-- Coupon Input --}}
                    <div class="flex items-end gap-2">
                        @if(!$coupon)
                            <div class="flex-1">
                                <x-form.input wire:model="coupon" name="coupon" :label="__('product.coupon')" placeholder="Masukkan kode promo" />
                            </div>
                            <button type="button" wire:click="applyCoupon" class="px-btn px-btn-obsidian px-btn-sm mb-0.5" wire:loading.attr="disabled">
                                <x-loading target="applyCoupon" />
                                <span wire:loading.remove wire:target="applyCoupon">{{ __('product.apply') }}</span>
                            </button>
                        @else
                            <div class="w-full px-slot p-3 flex items-center justify-between gap-2">
                                <span class="font-pixel font-bold text-sm text-[#F5BA26]">{{ $coupon->code }}</span>
                                <button type="button" wire:click="removeCoupon" class="font-pixel text-xs text-error hover:underline cursor-pointer">
                                    {{ __('product.remove') }}
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- Breakdown --}}
                    <div class="space-y-2.5 text-sm border-t border-neutral pt-4">
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('invoices.subtotal') }}</span>
                            <span class="font-pixel font-bold tabular text-base">{{ $formatMoney($total->subtotal, $total->currency ?? null) ?? $total->format($total->subtotal) }}</span>
                        </div>
                        @if ($total->tax > 0)
                            <div class="flex justify-between">
                                <span class="text-muted">{{ \App\Classes\Settings::tax()->name }} ({{ \App\Classes\Settings::tax()->rate }}%)</span>
                                <span class="font-pixel font-bold tabular text-base">{{ $formatMoney($total->tax, $total->currency ?? null) ?? $total->format($total->tax) }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-baseline pt-3 border-t border-neutral">
                            <span class="font-pixel font-bold text-base">{{ __('invoices.total') }}</span>
                            <span class="font-mono text-2xl font-bold tabular tracking-tight text-[#F5BA26]">
                                {{ $formatMoney($total->total, $total->currency ?? null) ?? $total->format($total->total) }}
                            </span>
                        </div>
                    </div>

                    @if(config('settings.tos'))
                        <div class="pt-1">
                            <x-form.checkbox wire:model="tos" name="tos">
                                {{ __('product.tos') }}
                                <a href="{{ config('settings.tos') }}" target="_blank" class="text-[#F5BA26] hover:underline">
                                    {{ __('product.tos_link') }}
                                </a>
                            </x-form.checkbox>
                        </div>
                    @endif

                    <x-button.primary wire:click="checkout" class="px-btn-gold text-base" wire:loading.attr="disabled">
                        <x-loading target="checkout" />
                        <div wire:loading.remove wire:target="checkout" class="flex items-center gap-2">
                            <x-pixel-icon name="qris" size="16" />
                            <span>Buat Tagihan &amp; Bayar QRIS</span>
                        </div>
                    </x-button.primary>

                    <p class="text-xs text-muted text-center">
                        Tagihan langsung dibuat dan kamu bisa bayar otomatis pakai QRIS di halaman berikutnya.
                    </p>
                </div>
            @endif
        </aside>
    </div>
</div>
