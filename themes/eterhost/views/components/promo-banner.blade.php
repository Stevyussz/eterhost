@props([
    'ctaUrl' => null,
    'compact' => false,
])

@php
    $enabled = filter_var(theme('promo_banner_enabled', true), FILTER_VALIDATE_BOOLEAN);
    $badge = trim((string) theme('promo_badge_label', 'GRAND OPENING PROMO'));
    $title = trim((string) theme('promo_banner_title', 'Hemat 25% Semua Paket + Gratis Setup Plugin & Bonus Voucher EterShop!'));
    $subtitle = trim((string) theme('promo_banner_subtitle', 'Ajak 1 teman sewa = sama-sama dapat diskon perpanjangan Rp 5.000. Dilengkapi Auto-Backup & Garansi 24 Jam.'));
    $strikePct = max(0, min(60, (int) theme('strike_price_percent', 25)));
@endphp

@if ($enabled && $title !== '')
    <aside aria-label="Promo EterHost"
        class="px-panel-gold relative overflow-hidden {{ $compact ? 'p-4 sm:p-5' : 'p-5 sm:p-7' }}"
        style="background: linear-gradient(135deg, #2B141B 0%, #21171D 52%, #291B14 100%);">
        {{-- Subtle Pixel Ember Corner Accents --}}
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -top-10 w-44 h-44 rounded-full opacity-25 blur-2xl"
            style="background: radial-gradient(circle, #F5BA26 0%, #CF372E 55%, transparent 75%);"></div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-2.5 max-w-3xl">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-chip px-chip-gold">
                        <x-pixel-icon name="flame" size="12" />
                        <span>{{ $badge !== '' ? $badge : 'PROMO SPESIAL' }}</span>
                    </span>
                    @if ($strikePct > 0)
                        <span class="px-chip px-chip-crimson">
                            <span>Hemat {{ $strikePct }}%</span>
                        </span>
                    @endif
                    <span class="px-chip px-chip-warped">
                        <span>Bonus Voucher EterShop</span>
                    </span>
                </div>

                <h2 class="px-title text-xl sm:text-2xl {{ $compact ? '' : 'lg:text-[28px]' }} text-[#FFF7EE]">
                    {{ $title }}
                </h2>

                @if ($subtitle !== '')
                    <p class="text-xs sm:text-sm text-[#E4D5CB] leading-relaxed">
                        {{ $subtitle }}
                    </p>
                @endif

                @if (!$compact)
                    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-xs font-semibold text-[#F7EDE2]">
                        <span class="inline-flex items-center gap-1.5">
                            <x-pixel-icon name="check" size="12" class="text-[#2EB8B0]" />
                            <span>Gratis Setup Plugin &amp; World</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-pixel-icon name="check" size="12" class="text-[#F5BA26]" />
                            <span>Auto-Backup World</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-pixel-icon name="check" size="12" class="text-[#EA5945]" />
                            <span>Garansi 24 Jam</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-pixel-icon name="check" size="12" class="text-[#F5BA26]" />
                            <span>Referral Diskon Rp 5.000</span>
                        </span>
                    </div>
                @endif
            </div>

            @if ($ctaUrl)
                <div class="shrink-0">
                    <a href="{{ $ctaUrl }}" wire:navigate class="px-btn px-btn-gold w-full lg:w-auto px-6">
                        <x-pixel-icon name="server" size="15" />
                        <span>Klaim Harga Promo</span>
                        <x-pixel-icon name="arrow-right" size="13" />
                    </a>
                </div>
            @elseif ($compact)
                <div class="shrink-0 grid grid-cols-2 gap-2 text-xs font-semibold text-[#F7EDE2]">
                    <span class="px-flat px-3 py-2 inline-flex items-center gap-1.5">
                        <x-pixel-icon name="check" size="12" class="text-[#2EB8B0] shrink-0" />
                        <span>Gratis Setup Plugin</span>
                    </span>
                    <span class="px-flat px-3 py-2 inline-flex items-center gap-1.5">
                        <x-pixel-icon name="check" size="12" class="text-[#F5BA26] shrink-0" />
                        <span>Auto-Backup</span>
                    </span>
                    <span class="px-flat px-3 py-2 inline-flex items-center gap-1.5">
                        <x-pixel-icon name="check" size="12" class="text-[#EA5945] shrink-0" />
                        <span>Garansi 24 Jam</span>
                    </span>
                    <span class="px-flat px-3 py-2 inline-flex items-center gap-1.5">
                        <x-pixel-icon name="check" size="12" class="text-[#F5BA26] shrink-0" />
                        <span>Referral Rp 5rb</span>
                    </span>
                </div>
            @endif
        </div>
    </aside>
@endif
