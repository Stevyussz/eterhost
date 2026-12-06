@php
    $appName = config('app.name', 'EterHost');
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
    $etershopUrl = trim((string) theme('etershop_url', 'https://eterverse.my.id'));
    $discordUrl = trim((string) theme('support_discord_url', ''));
    $igEtershop = trim((string) theme('social_instagram_etershop', 'https://www.instagram.com/etershop.eu'));
    $igEterpedia = trim((string) theme('social_instagram_eterpedia', 'https://www.instagram.com/eterpedia.mc'));
    $threadsEterpedia = trim((string) theme('social_threads_eterpedia', 'https://www.threads.net/@eterpedia.mc'));
    $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first();
    $packagesUrl = $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting';
@endphp

<footer class="w-full nether-ground text-[#F7EDE2] pt-14 pb-24 lg:pb-12 mt-16">
    <div class="container">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-6 items-start">
            {{-- Col 1: Brand Lockup --}}
            <div class="sm:col-span-2 lg:col-span-4 space-y-3.5">
                <div class="flex items-center gap-3">
                    <x-logo class="w-11 h-11 drop-shadow-[0_3px_6px_rgba(0,0,0,0.6)] shrink-0" />
                    <div>
                        <p class="font-pixel text-2xl font-bold text-[#FFF7EE] leading-none">{{ $appName }}</p>
                        @if(!empty($etershopUrl))
                            <a href="{{ $etershopUrl }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] font-bold uppercase tracking-[0.11em] text-[#DECFC6] hover:text-[#FFD97D] transition-colors">
                                <span class="w-1.5 h-1.5 bg-[#2EE6B8] inline-block shrink-0" aria-hidden="true"></span>
                                <span>by <span class="text-[#F5BA26]">EterShop</span> Ecosystem</span>
                            </a>
                        @else
                            <p class="inline-flex items-center gap-1.5 mt-1.5 text-[11px] font-bold uppercase tracking-[0.11em] text-[#DECFC6]">
                                <span class="w-1.5 h-1.5 bg-[#2EE6B8] inline-block shrink-0" aria-hidden="true"></span>
                                <span>by <span class="text-[#F5BA26]">EterShop</span></span>
                            </p>
                        @endif
                    </div>
                </div>
                <p class="text-sm text-[#D6C3B8] max-w-sm leading-relaxed">
                    Hosting server Minecraft NVMe Gen4 dengan node Singapore &amp; Indonesia, Panel Kontrol Server otomatis, dan pembayaran QRIS 24/7.
                </p>
            </div>

            {{-- Col 2: Quick Navigation --}}
            <div class="lg:col-span-3 space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#F5BA26]" style="font-family: var(--font-sans);">Akses Cepat</h2>
                <ul class="space-y-2.5 text-sm text-[#E8D8CE]">
                    <li>
                        <a href="{{ $packagesUrl }}" wire:navigate class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                            <x-pixel-icon name="server" size="13" class="text-[#EA5945]" />
                            <span>Halaman Paket Hosting</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('home') }}#kalkulator-ram" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                            <x-pixel-icon name="ram" size="13" class="text-[#F5BA26]" />
                            <span>Kalkulator Kebutuhan RAM</span>
                        </a>
                    </li>
                    @if(!empty($panelUrl))
                        <li>
                            <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="panel" size="13" class="text-[#2EB8B0]" />
                                <span>Buka Panel Server</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                    @if(!empty($etershopUrl))
                        <li>
                            <a href="{{ $etershopUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="chest" size="13" class="text-[#F5BA26]" />
                                <span>Toko EterShop Utama</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- Col 3: Official Social Channels (@Etershop.eu & @Eterpedia.mc) --}}
            <div class="lg:col-span-3 space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#F5BA26]" style="font-family: var(--font-sans);">Sosial &amp; Komunitas</h2>
                <ul class="space-y-2.5 text-sm text-[#E8D8CE]">
                    @if(!empty($igEtershop))
                        <li>
                            <a href="{{ $igEtershop }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="instagram" size="14" class="text-[#EA5945]" />
                                <span>IG @Etershop.eu</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                    @if(!empty($igEterpedia))
                        <li>
                            <a href="{{ $igEterpedia }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="instagram" size="14" class="text-[#F5BA26]" />
                                <span>IG @Eterpedia.mc</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                    @if(!empty($threadsEterpedia))
                        <li>
                            <a href="{{ $threadsEterpedia }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="threads" size="14" class="text-[#2EB8B0]" />
                                <span>Threads @Eterpedia.mc</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                    @if(!empty($discordUrl))
                        <li>
                            <a href="{{ $discordUrl }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#F5BA26] inline-flex items-center gap-2 transition-colors">
                                <x-pixel-icon name="spark" size="13" class="text-[#B07BFF]" />
                                <span>Komunitas Discord</span>
                                <x-pixel-icon name="external" size="10" />
                            </a>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- Col 4: Status & Legal --}}
            <div class="sm:col-span-2 lg:col-span-2 lg:text-right space-y-3">
                <div class="inline-flex items-center gap-2 px-chip px-chip-crimson">
                    <x-pixel-icon name="qris" size="13" />
                    <span>QRIS 24/7</span>
                </div>
                <p class="text-xs text-[#C7B3A8] leading-relaxed">
                    &copy; {{ date('Y') }} {{ $appName }}.<br class="hidden lg:inline"> Bagian dari EterShop.
                </p>
                <a href="https://paymenter.org" target="_blank" rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 text-xs text-[#C7B3A8] hover:text-[#FFF7EE] underline underline-offset-4">
                    <span>Powered by Paymenter</span>
                </a>
            </div>
        </div>
    </div>
</footer>
