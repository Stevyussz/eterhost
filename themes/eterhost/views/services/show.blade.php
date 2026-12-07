@php
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
    $panelDisplayUrl = theme('panel_url', 'https://panel.eterverse.my.id');
@endphp

<div class="container mt-10 flex flex-col gap-6">
    @if($invoice = $service->invoices()->where('status', 'pending')->first())
        <div class="px-panel-gold p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <x-pixel-icon name="qris" size="18" class="text-[#F5BA26] shrink-0" />
                <p class="text-sm font-medium text-base">{{ __('services.outstanding_invoice') }}</p>
            </div>
            <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="px-btn px-btn-gold px-btn-sm w-fit">
                {{ __('services.view_and_pay') }}
            </a>
        </div>
    @endif

    <div class="px-panel p-6 sm:p-8 flex flex-col gap-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 border-b border-neutral">
            <div class="flex items-center gap-3.5">
                <div class="px-slot size-14 grid place-items-center shrink-0">
                    <x-pixel-sprite name="crimsonBlock" size="36" />
                </div>
                <div>
                    <h1 class="px-title text-2xl sm:text-3xl text-base">{{ $service->product->name }}</h1>
                    <div class="text-sm text-muted mt-0.5">
                        @include('services.partials.label')
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold">
                    <x-pixel-icon name="panel" size="15" />
                    <span>Buka Panel Server</span>
                    <x-pixel-icon name="external" size="12" />
                </a>
                @if($service->upgradable)
                    <a href="{{ route('services.upgrade', $service->id) }}" wire:navigate class="px-btn px-btn-warped">
                        <span>{{ __('services.upgrade') }}</span>
                    </a>
                @endif
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="px-slot p-5 space-y-3 text-sm">
                <h2 class="font-pixel text-base font-bold text-[#F5BA26] pb-2 border-b border-neutral">{{ __('services.product_details') }}</h2>

                <div class="flex justify-between gap-3">
                    <span class="text-muted">{{ __('services.status') }}</span>
                    @if($service->cancellation && $service->status == 'active')
                        <span class="px-chip px-chip-gold">{{ __('services.statuses.cancellation_pending') }}</span>
                    @else
                        <span class="px-chip {{ $service->status == 'active' ? 'px-chip-warped' : ($service->status == 'cancelled' ? 'px-chip-crimson' : 'px-chip-gold') }}">
                            {{ ucfirst(__('services.statuses.' . $service->status)) }}
                        </span>
                    @endif
                </div>

                <div class="flex justify-between gap-3">
                    <span class="text-muted">{{ __('services.price') }}</span>
                    <span class="font-pixel font-bold tabular text-base">{{ $service->formattedPrice }}</span>
                </div>

                @if($service->plan->type == 'recurring')
                    <div class="flex justify-between gap-3">
                        <span class="text-muted">{{ __('services.billing_cycle') }}</span>
                        <span class="text-base">
                            {{ __('services.every_period', [
                                'period' => $service->plan->billing_period > 1 ? $service->plan->billing_period : '',
                                'unit' => trans_choice(__('services.billing_cycles.' . $service->plan->billing_unit), $service->plan->billing_period)
                            ]) }}
                        </span>
                    </div>
                    @if($service->expires_at)
                        <div class="flex justify-between gap-3">
                            <span class="text-muted">{{ __('services.renews_on') }}</span>
                            <span class="font-mono text-base">{{ $service->expires_at->format('d M Y') }}</span>
                        </div>
                    @endif
                @endif

                @include('services.partials.billing-agreement')

                @foreach ($fields as $field)
                    <div class="flex justify-between gap-3 pt-2 border-t border-neutral">
                        <span class="text-muted">{{ $field['label'] }}</span>
                        <span class="font-mono text-base text-right">{{ $field['text'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="px-slot p-5 flex flex-col justify-between gap-4">
                <div>
                    <h2 class="font-pixel text-base font-bold text-[#F5BA26] pb-2 border-b border-neutral">{{ __('services.actions') }}</h2>
                    <div class="mt-4 flex flex-wrap gap-2.5">
                        @if($service->upgrade()->where('status', 'pending')->exists())
                            <button type="button" class="px-btn px-btn-obsidian px-btn-sm"
                                @click="Alpine.store('notifications').addNotification([{message: '{{ __('services.upgrade_pending') }}', type: 'error'}])">
                                <span>{{ __('services.upgrade') }}</span>
                            </button>
                        @endif

                        @foreach ($buttons as $button)
                            @if (isset($button['function']))
                                <button type="button" class="px-btn px-btn-obsidian px-btn-sm" wire:click="goto('{{ $button['function'] }}')">
                                    {{ $button['label'] }}
                                </button>
                            @else
                                <a href="{{ $button['url'] }}"
                                    @if(!empty($button['target'])) target="{{ $button['target'] }}" @endif
                                    @if(($button['target'] ?? null) === '_blank') rel="noopener noreferrer" @endif
                                    class="px-btn px-btn-obsidian px-btn-sm">
                                    {{ $button['label'] }}
                                </a>
                            @endif
                        @endforeach

                        @if($service->cancellable)
                            <button type="button" class="px-btn px-btn-crimson px-btn-sm" wire:click="$set('showCancel', true)">
                                <span wire:loading.remove wire:target="$set('showCancel', true)">{{ __('services.cancel') }}</span>
                                <x-loading target="$set('showCancel', true)" />
                            </button>
                        @endif
                    </div>
                </div>

                <div class="px-flat p-3.5 text-xs text-muted leading-relaxed">
                    <strong class="font-pixel text-sm text-base block mb-1">Akses Cepat Panel Kontrol Server</strong>
                    Gunakan tombol <strong>Buka Panel Server</strong> di atas atau akses
                    <a href="{{ $panelDisplayUrl }}" target="_blank" rel="noopener noreferrer" class="text-[#F5BA26] font-mono underline">{{ $panelDisplayUrl }}</a>
                    dengan akun <span class="font-mono text-base">{{ Auth::user()->email }}</span> untuk mengatur Konsol, Startup Java, SFTP, dan Backup.
                </div>

                @if($showCancel)
                    <x-modal open="true" title="{{ __('services.cancellation', ['service' => $service->product->name]) }}" width="max-w-3xl">
                        <livewire:services.cancel :service="$service" />
                        <x-slot name="closeTrigger">
                            <button type="button" wire:click="$set('showCancel', false)" @click="open = false" class="px-btn px-btn-obsidian px-btn-sm">
                                <x-pixel-icon name="close" size="14" />
                            </button>
                        </x-slot>
                    </x-modal>
                @endif
            </div>
        </div>
    </div>

    @if (count($views) > 0)
        <div class="px-panel p-5">
            @if (count($views) > 1)
                <div class="flex flex-wrap gap-2 mb-4 border-b border-neutral pb-3">
                    @foreach ($views as $view)
                        <button type="button" wire:click="changeView('{{ $view['name'] }}')"
                            class="px-btn px-btn-sm {{ $view['name'] == $currentView ? 'px-btn-gold' : 'px-btn-obsidian' }}">
                            {{ $view['label'] }}
                        </button>
                    @endforeach
                </div>
            @endif

            <x-loading target="changeView" />
            <div wire:loading.remove wire:target="changeView">
                {!! $extensionView !!}
            </div>
        </div>
    @endif
</div>
