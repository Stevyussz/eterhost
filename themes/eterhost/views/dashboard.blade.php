@php
    $ssoReady = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        && \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::isReady();
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
    $panelDisplayUrl = theme('panel_url', 'https://panel.eterverse.my.id');
    $activeCount = Auth::user()->services()->where('status', 'active')->count();
    $unpaidCount = Auth::user()->invoices()->where('status', 'pending')->count();
    $openTicketsCount = Auth::user()->tickets()->where('status', '!=', 'closed')->count();
@endphp

<div class="container mt-10 flex flex-col gap-8">
    {{-- Top Welcome & Quick Panel Banner --}}
    <div class="px-panel p-6 sm:p-7 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div class="flex items-start gap-4">
            <x-logo class="w-12 h-12 shrink-0 mt-0.5 drop-shadow-[0_3px_6px_rgba(0,0,0,0.5)]" />
            <div>
                <x-navigation.breadcrumb />
                <h1 class="px-title text-2xl sm:text-3xl text-base mt-1.5">
                    Halo, {{ Auth::user()->name }}
                </h1>
                <p class="text-sm text-muted mt-1">
                    Kelola server Minecraft aktif, tagihan QRIS, dan tiket bantuan kamu dari satu dashboard.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold">
                <x-pixel-icon name="panel" size="16" />
                <span>Buka Game Panel</span>
                <x-pixel-icon name="external" size="12" />
            </a>
            @php $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first(); @endphp
            <a href="{{ $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting' }}" wire:navigate class="px-btn px-btn-crimson">
                <x-pixel-icon name="server" size="15" />
                <span>Pesan Server Baru</span>
            </a>
        </div>
    </div>

    {{-- Summary KPI Strip (100% Real User Counts from Database) --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <a href="{{ route('services') }}" wire:navigate class="px-panel hover-bob p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-muted">Server Aktif</span>
                <p class="font-mono text-3xl font-extrabold tabular text-[#2EB8B0] mt-1">{{ $activeCount }}</p>
            </div>
            <x-pixel-sprite name="warpedBlock" size="38" class="bob-target shrink-0" />
        </a>
        <a href="{{ route('invoices') }}" wire:navigate class="{{ $unpaidCount > 0 ? 'px-panel-gold' : 'px-panel' }} hover-bob p-5 flex items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-muted">Tagihan Pending</span>
                <p class="font-mono text-3xl font-extrabold tabular {{ $unpaidCount > 0 ? 'text-[#F5BA26]' : 'text-base' }} mt-1">{{ $unpaidCount }}</p>
            </div>
            <x-pixel-sprite name="gold" size="38" class="bob-target shrink-0" />
        </a>
        @if(!config('settings.tickets_disabled', false))
            <a href="{{ route('tickets') }}" wire:navigate class="px-panel hover-bob p-5 flex items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-muted">Tiket Terbuka</span>
                    <p class="font-mono text-3xl font-extrabold tabular text-base mt-1">{{ $openTicketsCount }}</p>
                </div>
                <x-pixel-sprite name="chest" size="38" class="bob-target shrink-0" />
            </a>
        @endif
    </div>

    {{-- Main 2-Column Dashboard Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {{-- Left 7 cols: Active Servers + Quick Panel Login Guide --}}
        <div class="lg:col-span-7 flex flex-col gap-6">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2.5">
                        <x-pixel-icon name="server" size="18" class="text-[#2EB8B0]" />
                        <h2 class="font-pixel text-xl font-bold text-base">{{ __('dashboard.active_services') }}</h2>
                    </div>
                    <a href="{{ route('services') }}" wire:navigate class="font-pixel text-sm font-bold text-[#F5BA26] hover:underline inline-flex items-center gap-1">
                        <span>{{ __('dashboard.view_all') }}</span>
                        <x-pixel-icon name="arrow-right" size="12" />
                    </a>
                </div>
                <livewire:services.widget status="active" />
            </div>

            {{-- Quick Pterodactyl Panel Guide --}}
            <div class="px-flat p-5" x-data="{ openGuide: false }">
                <button type="button" @click="openGuide = !openGuide"
                    class="w-full flex items-center justify-between gap-3 text-left cursor-pointer">
                    <div class="flex items-center gap-3">
                        <div class="px-slot size-10 grid place-items-center text-[#F5BA26] shrink-0">
                            <x-pixel-icon name="book" size="17" />
                        </div>
                        <div>
                            <h3 class="font-pixel text-base font-bold text-base">Cara Login ke Game Panel Pterodactyl</h3>
                            <p class="text-xs text-muted">Panduan cepat akses Console, File Manager, dan SFTP server kamu.</p>
                        </div>
                    </div>
                    <x-pixel-icon name="chevron" size="13" class="text-[#F5BA26] transition-transform duration-150" x-bind:class="openGuide ? 'rotate-180' : ''" />
                </button>
                <div x-show="openGuide" x-collapse x-cloak class="mt-4 pt-4 border-t border-neutral space-y-2 text-sm text-muted">
                    @if ($ssoReady)
                        <p>1. Klik tombol <strong class="text-[#F5BA26]">Buka Game Panel</strong> di atas untuk masuk otomatis 1-klik tanpa login ulang.</p>
                        <p>2. Akun panel kamu (<span class="font-mono text-base">{{ Auth::user()->email }}</span>) terhubung otomatis dengan sesi EterHost.</p>
                        <p>3. Dari dalam panel, klik server kamu untuk menyalin IP, start/stop server, atau upload plugin/mod.</p>
                    @else
                        <p>1. Buka <a href="{{ $panelDisplayUrl }}" target="_blank" rel="noopener noreferrer" class="text-[#F5BA26] font-mono underline">{{ $panelDisplayUrl }}</a>.</p>
                        <p>2. Login menggunakan email akun EterHost kamu (<span class="font-mono text-base">{{ Auth::user()->email }}</span>) dan password panel yang dikirim ke email saat server pertama kali aktif.</p>
                        <p>3. Jika lupa password panel, klik <strong>Forgot Password</strong> di halaman login Pterodactyl menggunakan email yang sama.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right 5 cols: Unpaid Invoices + Tickets + Extensions Hook (EterHostAiHelper) --}}
        <div class="lg:col-span-5 flex flex-col gap-6">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2.5">
                        <x-pixel-icon name="qris" size="18" class="text-[#F5BA26]" />
                        <h2 class="font-pixel text-xl font-bold text-base">{{ __('dashboard.unpaid_invoices') }}</h2>
                    </div>
                    <a href="{{ route('invoices') }}" wire:navigate class="font-pixel text-sm font-bold text-[#F5BA26] hover:underline inline-flex items-center gap-1">
                        <span>{{ __('dashboard.view_all') }}</span>
                        <x-pixel-icon name="arrow-right" size="12" />
                    </a>
                </div>
                <livewire:invoices.widget :limit="3" />
            </div>

            @if(!config('settings.tickets_disabled', false))
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2.5">
                            <x-pixel-icon name="shield" size="18" class="text-[#EA5945]" />
                            <h2 class="font-pixel text-xl font-bold text-base">{{ __('dashboard.open_tickets') }}</h2>
                        </div>
                        <a href="{{ route('tickets.create') }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                            <span>Buat Tiket</span>
                        </a>
                    </div>
                    <livewire:tickets.widget />
                </div>
            @endif

            {!! hook('pages.dashboard') !!}
        </div>
    </div>
</div>
