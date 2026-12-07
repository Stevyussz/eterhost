@php
    $formatMoney = function ($amount, $currencyObj) {
        if (strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return null;
    };

    $lower = strtolower((string) $product->name);
    $spriteName = (str_contains($lower, 'netherite') || preg_match('/\b16\s*gb\b/', $lower)) ? 'netherite'
        : ((str_contains($lower, 'diamond') || preg_match('/\b(8|12)\s*gb\b/', $lower)) ? 'diamond'
        : ((str_contains($lower, 'gold') || preg_match('/\b(4|6)\s*gb\b/', $lower)) ? 'gold'
        : ((str_contains($lower, 'iron') || preg_match('/\b2\s*gb\b/', $lower)) ? 'iron'
        : ((str_contains($lower, 'copper') || preg_match('/\b1\s*gb\b/', $lower)) ? 'copper' : 'crimsonBlock'))));
@endphp

<div class="container mt-10">
    {{-- Top Step Progress with Minecraft XP Bar --}}
    <div class="mb-6 px-panel p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('category.show', ['category' => $category->slug]) }}" wire:navigate
                class="px-btn px-btn-obsidian px-btn-sm">
                <x-pixel-icon name="arrow-left" size="13" />
                <span>Kembali</span>
            </a>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26]">Langkah 1 dari 2</p>
                <p class="text-base font-bold text-base">Konfigurasi Server Minecraft</p>
            </div>
        </div>
        <div class="w-full sm:w-56 space-y-1">
            <div class="flex justify-between text-xs font-semibold text-muted">
                <span>Progres Pesanan</span>
                <span class="font-mono text-[#F5BA26]">50%</span>
            </div>
            <div class="px-bar" role="progressbar" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100">
                <span style="width: 50%"></span>
            </div>
        </div>
    </div>

    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Product Header, Plan Slots & Visual Configurable Options --}}
        <div class="w-full lg:col-span-8 flex flex-col gap-6">
            {{-- Product Summary Header --}}
            <div class="px-panel p-5 sm:p-6 flex flex-col sm:flex-row gap-5 items-start">
                @if ($product->image)
                    <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="size-16 object-cover shrink-0">
                @else
                    <x-pixel-sprite :name="$spriteName" size="52" class="shrink-0" />
                @endif
                <div class="min-w-0 flex-1">
                    <span class="px-chip">{{ $category->name }}</span>
                    <h1 class="px-title text-2xl sm:text-3xl text-base mt-2">{{ $product->name }}</h1>
                    @if ($product->description)
                        <article class="prose dark:prose-invert prose-sm max-w-none text-muted mt-2 prose-strong:text-base prose-ul:my-1">
                            {!! $product->description !!}
                        </article>
                    @endif
                </div>
            </div>

            {{-- Billing Cycle / Plan Inventory Slots --}}
            @if ($product->availablePlans()->count() > 1)
                <div class="px-panel p-5 sm:p-6 flex flex-col gap-4">
                    <div>
                        <h2 class="font-pixel text-xl font-bold text-base">{{ __('general.select_plan') }}</h2>
                        <p class="text-xs text-muted mt-0.5">Pilih durasi sewa server yang paling pas untuk rencanamu.</p>
                    </div>
                    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                        @foreach ($product->availablePlans() as $availablePlan)
                            @php
                                $planPrice = $availablePlan->price();
                                $rpStr = $formatMoney($planPrice->price, $planPrice->currency);
                                $isSelectedPlan = (string) $plan_id === (string) $availablePlan->id;
                            @endphp
                            <button type="button"
                                wire:click="$set('plan_id', {{ $availablePlan->id }})"
                                aria-pressed="{{ $isSelectedPlan ? 'true' : 'false' }}"
                                class="px-slot p-4 text-left cursor-pointer flex flex-col gap-1.5 {{ $isSelectedPlan ? 'is-selected' : '' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-base">{{ $availablePlan->name }}</span>
                                    @if ($isSelectedPlan)
                                        <x-pixel-icon name="check" size="14" class="text-[#F5BA26] shrink-0" />
                                    @endif
                                </div>
                                <span class="font-mono text-lg font-bold tabular text-[#F5BA26]">
                                    {{ $rpStr ?? $planPrice->formatted->price }}
                                </span>
                                @if ($planPrice->has_setup_fee)
                                    <span class="text-xs text-muted">+ {{ $planPrice->formatted->setup_fee }} {{ __('product.setup_fee') }}</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Product Configurable Options (Recessed Inventory Slots) --}}
            @if ($product->configOptions->isNotEmpty())
                <div class="px-panel p-5 sm:p-6 flex flex-col gap-6">
                    <div>
                        <h2 class="text-xl font-bold text-base">Konfigurasi Server Minecraft</h2>
                        <p class="text-xs sm:text-sm text-muted mt-1">
                            Baru pertama kali bikin server? Pilih <strong class="text-[#F5BA26]">PaperMC</strong> + lokasi <strong class="text-[#F5BA26]">Singapore</strong> untuk ping rendah dan gampang pasang plugin.
                        </p>
                    </div>

                    @foreach ($product->configOptions as $configOption)
                        @php
                            $showPriceTag = $configOption->children->filter(fn ($value) => !$value->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit)->is_free)->count() > 0;
                            $useVisualCards = in_array($configOption->type, ['radio', 'select']) && $configOption->children->count() <= 8;
                        @endphp

                        @if ($useVisualCards)
                            <div class="flex flex-col gap-2.5">
                                <label class="text-sm font-bold text-base flex items-center gap-1.5">
                                    <span>{{ $configOption->name }}</span>
                                    <span class="text-[#F5BA26]">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($configOption->children as $configOptionValue)
                                        @php
                                            $optPrice = $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit);
                                            $isSelected = (string) ($configOptions[$configOption->id] ?? '') === (string) $configOptionValue->id;
                                            $optRp = ($showPriceTag && $optPrice->available && (float) $optPrice->price > 0)
                                                ? ($formatMoney($optPrice->price, $optPrice->currency) ?? (string) $optPrice)
                                                : null;
                                        @endphp
                                        <label for="cfg-{{ $configOption->id }}-{{ $configOptionValue->id }}"
                                            class="px-slot p-3.5 cursor-pointer flex items-center justify-between gap-3 {{ $isSelected ? 'is-selected' : '' }}">
                                            <input type="radio"
                                                id="cfg-{{ $configOption->id }}-{{ $configOptionValue->id }}"
                                                name="configOptions[{{ $configOption->id }}]"
                                                wire:model.live="configOptions.{{ $configOption->id }}"
                                                value="{{ $configOptionValue->id }}"
                                                class="sr-only" />
                                            <div class="min-w-0">
                                                <span class="text-sm font-bold text-base block truncate">{{ $configOptionValue->name }}</span>
                                                @if ($optRp)
                                                    <span class="font-mono text-xs font-semibold text-[#F5BA26]">+ {{ $optRp }}</span>
                                                @elseif ($showPriceTag)
                                                    <span class="text-xs font-semibold text-[#2EB8B0]">Termasuk (Gratis)</span>
                                                @endif
                                            </div>
                                            @if ($isSelected)
                                                <x-pixel-icon name="check" size="14" class="text-[#F5BA26] shrink-0" />
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                @error('configOptions.' . $configOption->id)
                                    <p class="text-xs text-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <x-form.configoption :config="$configOption" :name="'configOptions.' . $configOption->id" :showPriceTag="$showPriceTag" :plan="$plan">
                                @if ($configOption->type == 'select')
                                    @foreach ($configOption->children as $configOptionValue)
                                        <option value="{{ $configOptionValue->id }}">
                                            {{ $configOptionValue->name }}
                                            {{ ($showPriceTag && $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit)->available) ? ' - ' . $configOptionValue->price(billing_period: $plan->billing_period, billing_unit: $plan->billing_unit) : '' }}
                                        </option>
                                    @endforeach
                                @endif
                            </x-form.configoption>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Server Extension Checkout Config --}}
            @php $extCheckoutConfigs = $this->getCheckoutConfig(); @endphp
            @if (!empty($extCheckoutConfigs))
                <div class="px-panel p-5 sm:p-6 flex flex-col gap-5">
                    <div>
                        <h2 class="font-pixel text-xl font-bold text-base">Detail Instalasi Panel</h2>
                        <p class="text-xs text-muted mt-0.5">Isi nama server atau pengaturan awal untuk pembuatan server otomatis di panel.</p>
                    </div>
                    @foreach ($extCheckoutConfigs as $rawConfig)
                        @php
                            $configOption = (object) $rawConfig;
                            $extOptions = is_array($configOption->options ?? null) ? $configOption->options : [];
                            $useExtCards = in_array($configOption->type ?? '', ['radio', 'select']) && count($extOptions) > 0 && count($extOptions) <= 8;
                        @endphp

                        @if ($useExtCards)
                            <div class="flex flex-col gap-2.5">
                                <label class="font-pixel text-sm font-bold text-base">
                                    {{ __($configOption->label ?? $configOption->name) }}
                                    @if ($configOption->required ?? false)
                                        <span class="text-[#F5BA26]">*</span>
                                    @endif
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @foreach ($extOptions as $optVal => $optLabel)
                                        @php
                                            $isExtSelected = (string) ($checkoutConfig[$configOption->name] ?? '') === (string) $optVal;
                                        @endphp
                                        <label for="ext-{{ $configOption->name }}-{{ $loop->index }}"
                                            class="px-slot p-3.5 cursor-pointer flex items-center justify-between gap-3 {{ $isExtSelected ? 'is-selected' : '' }}">
                                            <input type="radio"
                                                id="ext-{{ $configOption->name }}-{{ $loop->index }}"
                                                name="checkoutConfig[{{ $configOption->name }}]"
                                                wire:model.live="checkoutConfig.{{ $configOption->name }}"
                                                value="{{ $optVal }}"
                                                class="sr-only" />
                                            <span class="font-pixel text-sm font-bold text-base truncate">{{ $optLabel }}</span>
                                            @if ($isExtSelected)
                                                <x-pixel-icon name="check" size="14" class="text-[#F5BA26] shrink-0" />
                                            @endif
                                        </label>
                                    @endforeach
                                </div>
                                @if (!empty($configOption->description))
                                    <p class="text-xs text-muted">{{ $configOption->description }}</p>
                                @endif
                                @error('checkoutConfig.' . $configOption->name)
                                    <p class="text-xs text-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @else
                            <x-form.configoption :config="$configOption" :name="'checkoutConfig.' . $configOption->name">
                                @if (($configOption->type ?? '') == 'select')
                                    @foreach ($extOptions as $configOptionValue => $configOptionValueName)
                                        <option value="{{ $configOptionValue }}">{{ $configOptionValueName }}</option>
                                    @endforeach
                                @endif
                            </x-form.configoption>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Right Column: Sticky Order Summary --}}
        <aside class="w-full lg:col-span-4 lg:sticky lg:top-24">
            <div class="px-panel-gold p-5 sm:p-6 flex flex-col gap-4">
                <div class="flex items-center justify-between border-b border-neutral pb-3">
                    <h2 class="font-pixel text-lg font-bold text-base">{{ __('product.order_summary') }}</h2>
                    <span class="px-chip px-chip-gold">{{ $plan->name }}</span>
                </div>

                <div class="space-y-2.5 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-muted">Paket</span>
                        <span class="font-bold text-base text-right">{{ $product->name }}</span>
                    </div>

                    @foreach ($product->configOptions as $opt)
                        @php
                            $val = $configOptions[$opt->id] ?? null;
                            $displayVal = $opt->type === 'checkbox'
                                ? ($val ? 'Ya' : 'Tidak')
                                : (in_array($opt->type, ['text', 'number']) ? $val : $opt->children->where('id', $val)->first()?->name);
                        @endphp
                        @if ($displayVal)
                            <div class="flex justify-between gap-2">
                                <span class="text-muted">{{ $opt->name }}</span>
                                <span class="font-medium text-base text-right">{{ $displayVal }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="border-t border-neutral pt-4 space-y-2 text-sm">
                    @if ($total->total_tax > 0)
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('invoices.subtotal') }}</span>
                            <span class="font-pixel tabular text-base">{{ $formatMoney($total->subtotal, $total->currency) ?? $total->format($total->subtotal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">{{ \App\Classes\Settings::tax()->name }} ({{ \App\Classes\Settings::tax()->rate }}%)</span>
                            <span class="font-pixel tabular text-base">{{ $total->formatted->total_tax }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between items-baseline pt-2 border-t border-neutral">
                        <span class="font-pixel font-bold text-base">{{ __('product.total_today') }}</span>
                        <span class="font-mono text-2xl font-bold tabular tracking-tight text-[#F5BA26]">
                            {{ $formatMoney($total->total, $total->currency) ?? (string) $total }}
                        </span>
                    </div>

                    @if ($total->setup_fee > 0 && $plan->type == 'recurring')
                        <div class="flex justify-between text-xs text-muted">
                            <span>{{ __('product.then_after_x', ['time' => $plan->billing_period . ' ' . trans_choice(__('services.billing_cycles.' . $plan->billing_unit), $plan->billing_period)]) }}</span>
                            <span class="font-pixel tabular">{{ $formatMoney($total->price, $total->currency) ?? $total->format($total->price) }}</span>
                        </div>
                    @endif
                </div>

                @if (($product->stock > 0 || !$product->stock) && $product->price()->available)
                    <div class="pt-1">
                        <x-button.primary wire:click="checkout" wire:loading.attr="disabled" class="px-btn-gold text-base">
                            <x-loading target="checkout" />
                            <div wire:loading.remove wire:target="checkout" class="flex items-center gap-2">
                                <span>Lanjut ke Keranjang</span>
                                <x-pixel-icon name="arrow-right" size="14" />
                            </div>
                        </x-button.primary>
                    </div>
                @endif

                <div class="pt-3 border-t border-neutral text-xs text-muted flex items-center gap-2.5">
                    <x-pixel-icon name="qris" size="18" class="text-[#F5BA26] shrink-0" />
                    <span>Mendukung pembayaran instan <strong>QRIS</strong> (DANA, GoPay, OVO, ShopeePay &amp; Mobile Banking).</span>
                </div>
            </div>
        </aside>
    </div>
</div>
