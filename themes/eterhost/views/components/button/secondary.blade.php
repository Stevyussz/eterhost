<button
    {{ $attributes->merge(['class' => 'px-btn px-btn-obsidian w-full']) }}>
    @if (isset($type) && $type === 'submit')
        <div role="status" wire:loading {{ $attributes->only('wire:target') }}>
            <x-ri-loader-5-fill aria-hidden="true" class="size-5 me-1 fill-current animate-spin" />
            <span class="sr-only">{{ __('common.loading') }}</span>
        </div>
        <div wire:loading.remove {{ $attributes->only('wire:target') }} class="inline-flex items-center justify-center gap-2">
            {{ $slot }}
        </div>
    @else
        {{ $slot }}
    @endif
</button>
