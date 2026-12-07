<x-app-layout>
    <x-slot name="title">
        {{ __('errors.500.title') }}
    </x-slot>

    <div class="container py-16 sm:py-24 flex flex-col items-center justify-center text-center">
        <div class="px-panel p-8 sm:p-12 max-w-lg w-full flex flex-col items-center gap-4">
            <x-logo class="w-16 h-16 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <span class="px-chip px-chip-crimson font-mono">ERROR 500</span>
            <h1 class="px-title text-3xl sm:text-4xl text-base">
                {{ __('errors.500.title') }}
            </h1>
            <p class="text-sm sm:text-base text-[#D8C7BD] leading-relaxed">
                {{ __('errors.500.message') }}
            </p>
            <div class="pt-2 flex flex-wrap items-center justify-center gap-3 w-full">
                <a href="{{ route('home') }}" wire:navigate class="px-btn px-btn-gold">
                    <x-pixel-icon name="home" size="14" />
                    <span>{{ __('errors.404.return_home') }}</span>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
