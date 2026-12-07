@php
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
@endphp

<div class="container mt-10 space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <x-navigation.breadcrumb />
            <h1 class="px-title text-2xl sm:text-3xl text-base mt-1">Daftar Layanan &amp; Server Saya</h1>
        </div>
        <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold w-fit">
            <x-pixel-icon name="panel" size="15" />
            <span>Buka Panel Server</span>
            <x-pixel-icon name="external" size="12" />
        </a>
    </div>

    <div class="grid md:grid-cols-2 gap-5">
        @forelse ($services as $service)
            <div class="px-panel p-5 flex flex-col gap-4">
                <div class="flex items-start justify-between gap-3">
                    <a href="{{ route('services.show', $service) }}" wire:navigate class="flex items-center gap-3 min-w-0 group">
                        <div class="px-slot size-12 grid place-items-center shrink-0">
                            <x-pixel-sprite name="crimsonBlock" size="30" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="font-pixel text-lg font-bold text-base truncate group-hover:text-[#F5BA26]">{{ $service->label }}</h2>
                            <p class="text-xs text-muted">{{ $service->product->category->name }}</p>
                        </div>
                    </a>

                    @if ($service->status === 'active')
                        <span class="px-chip px-chip-warped">{{ __('services.statuses.active') }}</span>
                    @elseif ($service->status === 'suspended' || $service->status === 'cancelled')
                        <span class="px-chip px-chip-crimson">{{ __('services.statuses.' . $service->status) }}</span>
                    @else
                        <span class="px-chip px-chip-gold">{{ __('services.statuses.' . $service->status) }}</span>
                    @endif
                </div>

                <div class="px-slot p-3 text-xs flex flex-wrap justify-between gap-2 text-muted">
                    <span>
                        Siklus:
                        <strong class="text-base">
                            {{ in_array($service->plan->type, ['recurring']) ? __('services.every_period', ['period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '', 'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit), $service->plan->billing_period)]) : 'Sekali Bayar' }}
                        </strong>
                    </span>
                    @if($service->expires_at)
                        <span>Jatuh Tempo: <strong class="font-mono text-base">{{ $service->expires_at->format('d M Y') }}</strong></span>
                    @endif
                </div>

                <div class="mt-auto grid grid-cols-2 gap-2.5">
                    <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold px-btn-sm">
                        <x-pixel-icon name="panel" size="13" />
                        <span>Panel Server</span>
                    </a>
                    <a href="{{ route('services.show', $service) }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                        <span>Kelola Server</span>
                    </a>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 px-panel p-8 text-center flex flex-col items-center gap-3">
                <div class="px-slot size-14 grid place-items-center">
                    <x-pixel-sprite name="chest" size="36" />
                </div>
                <p class="text-sm text-muted">{{ __('services.no_services') }}</p>
                @php $firstCat = \App\Models\Category::whereNull('parent_id')->orderBy('sort')->first(); @endphp
                <a href="{{ $firstCat ? route('category.show', ['category' => $firstCat->slug]) : route('home') . '#kategori-hosting' }}" wire:navigate class="px-btn px-btn-crimson">
                    <span>Pilih Paket Server</span>
                </a>
            </div>
        @endforelse
    </div>

    {{ $services->links() }}
</div>
