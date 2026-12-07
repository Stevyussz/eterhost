@php
    $appName = config('app.name', 'EterHost');
    $panelUrl = theme('panel_url', 'https://panel.eterverse.my.id');
    $etershopUrl = theme('etershop_url', 'https://eterverse.my.id');
    $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first();
    $packagesUrl = $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting';

    $isHome = request()->routeIs('home');
    $isProducts = request()->routeIs('category.show', 'products.*');
    $isCart = request()->routeIs('cart');
    $isDashboard = request()->routeIs('dashboard', 'services*', 'invoices*', 'tickets*', 'account*');
@endphp

<header class="w-full crimson-top fixed top-0 left-0 right-0 z-30 text-[#FFF7EE]">
    <nav aria-label="Navigasi utama"
        x-data="{
            slideOverOpen: false,
            hasAside: !!document.getElementById('main-aside')
        }"
        x-init="$watch('slideOverOpen', value => { document.documentElement.style.overflow = value ? 'hidden' : '' })"
        class="relative z-40 w-full">
        <div class="flex items-center justify-between h-[64px] sm:h-[68px] gap-3" :class="hasAside ? 'w-full px-4 lg:px-8' : 'container'">
            {{-- Brand Crest + Nav Links --}}
            <div class="flex items-center gap-5 lg:gap-6 min-w-0">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group min-w-0 shrink-0" wire:navigate aria-label="{{ $appName }} Beranda">
                    <x-logo class="w-9 h-9 sm:w-10 sm:h-10 group-hover:scale-105 transition-transform duration-150 drop-shadow-[0_3px_6px_rgba(0,0,0,0.55)] shrink-0" />
                    @if(theme('logo_display', 'logo-and-name') != 'logo-only')
                        <span class="flex flex-col leading-none min-w-0">
                            <span class="font-pixel text-[21px] sm:text-2xl font-bold tracking-wide text-[#FFF7EE] drop-shadow-[2px_2px_0_#3A090E] truncate">
                                {{ $appName }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 mt-0.5 text-[10px] font-bold uppercase tracking-[0.12em] text-[#FFE4BC]/90">
                                <span class="w-1.5 h-1.5 bg-[#2EE6B8] inline-block shrink-0" aria-hidden="true"></span>
                                <span>by <span class="text-[#FFD97D]">EterShop</span></span>
                            </span>
                        </span>
                    @endif
                </a>

                <div class="hidden md:flex items-center gap-1.5">
                    @foreach (\App\Classes\Navigation::getLinks() as $nav)
                        @if (isset($nav['children']) && count($nav['children']) > 0)
                            <div class="relative">
                                <x-dropdown>
                                    <x-slot:trigger>
                                        <span class="px-2.5 py-1.5 text-sm font-semibold text-[#FFF7EE] hover:text-[#FFD97D]">
                                            {{ $nav['name'] }}
                                        </span>
                                    </x-slot:trigger>
                                    <x-slot:content>
                                        <div class="flex flex-col gap-1">
                                            @foreach ($nav['children'] as $child)
                                                <x-navigation.link
                                                    :href="$child['url']"
                                                    :spa="isset($child['spa']) ? $nav['spa'] : true"
                                                    class="px-2.5 py-2 text-sm font-semibold text-base hover:bg-background">
                                                    {{ $child['name'] }}
                                                </x-navigation.link>
                                            @endforeach
                                        </div>
                                    </x-slot:content>
                                </x-dropdown>
                            </div>
                        @else
                            <a
                                href="{{ $nav['url'] }}"
                                @if(isset($nav['spa']) ? $nav['spa'] : true) wire:navigate @endif
                                class="px-3 py-1.5 text-sm font-semibold transition-colors {{ ($nav['active'] ?? false) ? 'bg-[#5E1117] text-[#FFD97D] px-frame' : 'text-[#FFF7EE]/95 hover:text-[#FFD97D]' }}"
                                style="{{ ($nav['active'] ?? false) ? '--frame:#0B0507;' : '' }}"
                            >
                                {{ $nav['name'] }}
                            </a>
                        @endif
                    @endforeach

                    @if(!empty($etershopUrl))
                        <a href="{{ $etershopUrl }}" target="_blank" rel="noopener noreferrer"
                            class="hidden xl:inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium text-[#FFE7C7]/90 hover:text-[#FFD97D]">
                            <x-pixel-icon name="chest" size="13" />
                            <span>EterShop</span>
                            <x-pixel-icon name="external" size="10" />
                        </a>
                    @endif
                </div>
            </div>

            {{-- Right Actions --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div class="text-[#FFF7EE] [&_a]:text-[#FFF7EE] [&_button]:text-[#FFF7EE]">
                    <livewire:components.cart />
                </div>

                <div class="hidden md:flex items-center gap-1 text-[#FFF7EE] [&_button]:text-[#FFF7EE]">
                    <livewire:components.locale-switch />
                    <x-theme-toggle />
                </div>

                @if(auth()->check())
                    <div class="text-[#FFF7EE] [&_button]:text-[#FFF7EE]">
                        <livewire:components.notifications />
                    </div>
                    <div class="hidden lg:flex">
                        <x-dropdown :showArrow="false">
                            <x-slot:trigger>
                                <span class="flex items-center gap-2 bg-[#5E1117] px-2.5 py-1 px-frame" style="--frame:#0B0507;">
                                    <img src="{{ auth()->user()->avatar }}" class="size-6 object-cover border border-[#0B0507] bg-background" alt="{{ auth()->user()->name }}" />
                                    <span class="text-xs font-semibold text-[#FFF7EE] max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                                </span>
                            </x-slot:trigger>
                            <x-slot:content>
                                <div class="flex flex-col p-2 mb-1 border-b border-neutral">
                                    <span class="text-sm font-bold text-base break-words">{{ auth()->user()->name }}</span>
                                    <span class="text-xs text-muted break-words">{{ auth()->user()->email }}</span>
                                </div>
                                <div class="flex flex-col gap-1">
                                    @foreach (\App\Classes\Navigation::getAccountDropdownLinks() as $nav)
                                        <x-navigation.link :href="$nav['url']" :spa="isset($nav['spa']) ? $nav['spa'] : true">
                                            {{ $nav['name'] }}
                                        </x-navigation.link>
                                    @endforeach
                                    <livewire:auth.logout />
                                </div>
                            </x-slot:content>
                        </x-dropdown>
                    </div>
                @else
                    <div class="hidden lg:flex items-center gap-2.5">
                        <a href="{{ route('login') }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                            {{ __('navigation.login') }}
                        </a>
                        @if(!config('settings.registration_disabled', false))
                            <a href="{{ route('register') }}" wire:navigate class="px-btn px-btn-gold px-btn-sm">
                                {{ __('navigation.register') }}
                            </a>
                        @endif
                    </div>
                @endif

                <button
                    type="button"
                    @click="slideOverOpen = !slideOverOpen"
                    class="w-9 h-9 sm:w-10 sm:h-10 flex lg:hidden items-center justify-center bg-[#5E1117] text-[#FFF7EE] px-frame cursor-pointer"
                    style="--frame:#0B0507;"
                    aria-label="Buka menu navigasi"
                    :aria-expanded="slideOverOpen"
                >
                    <span x-show="!slideOverOpen"><x-pixel-icon name="menu" size="16" /></span>
                    <span x-show="slideOverOpen" x-cloak><x-pixel-icon name="close" size="16" /></span>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <template x-teleport="body">
            <div
                x-show="slideOverOpen"
                @keydown.window.escape="slideOverOpen = false"
                x-cloak
                class="fixed left-0 right-0 top-[64px] w-full z-[99]"
                style="height: calc(100dvh - 64px);"
                aria-modal="true"
                tabindex="-1"
            >
                <div
                    x-show="slideOverOpen"
                    @click.away="slideOverOpen = false"
                    x-transition.opacity.duration.150ms
                    class="absolute inset-0 overflow-y-auto flex flex-col p-4 pb-24"
                    style="background: var(--nether-bg); border-top: 3px solid var(--nether-frame);"
                >
                    <div class="flex-1 min-h-0 overflow-y-auto space-y-2">
                        <x-navigation.sidebar-links />
                    </div>
                    <div class="mt-5 pt-4 border-t border-neutral space-y-3">
                        @if(auth()->check())
                            <div class="flex items-center gap-3 py-2">
                                <img src="{{ auth()->user()->avatar }}" class="size-10 object-cover border-2 border-neutral bg-background" alt="{{ auth()->user()->name }}" />
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-base truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-muted truncate">{{ auth()->user()->email }}</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                @foreach (\App\Classes\Navigation::getAccountDropdownLinks() as $nav)
                                    <x-navigation.link :href="$nav['url']" :spa="isset($nav['spa']) ? $nav['spa'] : true">
                                        {{ $nav['name'] }}
                                    </x-navigation.link>
                                @endforeach
                                <livewire:auth.logout />
                            </div>
                        @else
                            <div class="grid grid-cols-2 gap-3">
                                <a href="{{ route('login') }}" wire:navigate class="px-btn px-btn-obsidian">
                                    {{ __('navigation.login') }}
                                </a>
                                @if(!config('settings.registration_disabled', false))
                                    <a href="{{ route('register') }}" wire:navigate class="px-btn px-btn-gold">
                                        {{ __('navigation.register') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </template>
    </nav>
</header>

{{-- Mobile Minecraft Hotbar Navigation (Pinned Bottom on < lg) --}}
<nav aria-label="Hotbar mobile" class="lg:hidden fixed bottom-0 left-0 right-0 z-30 border-t-[3px] px-2 py-2"
    style="background: var(--nether-panel); border-color: var(--nether-frame);">
    <div class="grid grid-cols-4 gap-2 max-w-md mx-auto">
        <a href="{{ route('home') }}" wire:navigate
            aria-current="{{ $isHome ? 'page' : 'false' }}"
            class="px-slot py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isHome ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
            <x-pixel-icon name="home" size="15" />
            <span>Beranda</span>
        </a>
        <a href="{{ $packagesUrl }}" wire:navigate
            aria-current="{{ $isProducts ? 'page' : 'false' }}"
            class="px-slot py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isProducts ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
            <x-pixel-icon name="server" size="15" />
            <span>Paket</span>
        </a>
        <a href="{{ route('cart') }}" wire:navigate
            aria-current="{{ $isCart ? 'page' : 'false' }}"
            class="px-slot py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isCart ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
            <x-pixel-icon name="cart" size="15" />
            <span>Keranjang</span>
        </a>
        @if(auth()->check())
            <a href="{{ route('dashboard') }}" wire:navigate
                aria-current="{{ $isDashboard ? 'page' : 'false' }}"
                class="px-slot py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isDashboard ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
                <x-pixel-icon name="panel" size="15" />
                <span>Dasbor</span>
            </a>
        @else
            <a href="{{ route('login') }}" wire:navigate
                class="px-slot py-1.5 px-1 flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold text-muted">
                <x-pixel-icon name="user" size="15" />
                <span>Masuk</span>
            </a>
        @endif
    </div>
</nav>
