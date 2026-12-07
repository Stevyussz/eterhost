@php
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
@endphp

<div class="space-y-4">
    @forelse ($services as $service)
        <div class="px-panel p-4 sm:p-5 flex flex-col gap-3.5">
            <div class="flex items-start justify-between gap-3">
                <a href="{{ route('services.show', $service) }}" wire:navigate class="flex items-center gap-3 min-w-0 group">
                    <x-pixel-sprite name="crimsonBlock" size="34" class="shrink-0" />
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-base truncate group-hover:text-[#F5BA26] transition">{{ $service->label }}</h3>
                        <p class="text-xs text-muted truncate">
                            {{ $service->product->category->name }}
                            @if ($service->expires_at)
                                • Jatuh tempo: <span class="font-mono text-base">{{ $service->expires_at->format('d M Y') }}</span>
                            @endif
                        </p>
                    </div>
                </a>

                @if ($service->status === 'active')
                    <span class="px-chip px-chip-warped shrink-0">{{ __('services.statuses.active') }}</span>
                @elseif ($service->status === 'suspended' || $service->status === 'cancelled')
                    <span class="px-chip px-chip-crimson shrink-0">{{ __('services.statuses.' . $service->status) }}</span>
                @else
                    <span class="px-chip px-chip-gold shrink-0">{{ __('services.statuses.' . $service->status) }}</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-neutral">
                <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold px-btn-sm">
                    <x-pixel-icon name="panel" size="13" />
                    <span>Buka Panel Server</span>
                </a>
                <a href="{{ route('services.show', $service) }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                    <span>Kelola / Perpanjang</span>
                </a>
                @if ($service->upgradable)
                    <a href="{{ route('services.upgrade', $service->id) }}" wire:navigate class="px-btn px-btn-warped px-btn-sm">
                        <span>{{ __('services.upgrade') }}</span>
                    </a>
                @endif
            </div>
        </div>
    @empty
        <div class="px-panel p-6 text-center flex flex-col items-center gap-3">
            <div class="px-slot size-12 grid place-items-center">
                <x-pixel-sprite name="chest" size="30" />
            </div>
            <p class="text-sm text-muted">Belum ada server aktif. Yuk buat server Minecraft pertamamu!</p>
            @php $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first(); @endphp
            <a href="{{ $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting' }}" wire:navigate class="px-btn px-btn-crimson px-btn-sm">
                <span>Pilih Paket Server</span>
            </a>
        </div>
    @endforelse
</div>
