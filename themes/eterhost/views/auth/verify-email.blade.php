<div class="container py-10 sm:py-16">
    <div class="mx-auto w-full max-w-[540px] px-panel p-6 sm:p-8 flex flex-col gap-5 text-center">
        <div class="flex flex-col items-center gap-3 pb-3 border-b border-neutral">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.verification.notice') }}</h1>
        </div>

        <p class="text-sm text-[#DECFC6] leading-relaxed">{{ __('auth.verification.check_your_email') }}</p>

        <form class="flex flex-col gap-4" wire:submit.prevent="submit" id="verify-email">
            <x-captcha :form="'verify-email'" />

            <p class="text-xs sm:text-sm text-muted">{{ __('auth.verification.not_received') }}</p>
            <x-button.primary class="w-full px-btn-gold" type="submit">
                <span>{{ __('auth.verification.request_another') }}</span>
            </x-button.primary>
        </form>
    </div>
</div>
