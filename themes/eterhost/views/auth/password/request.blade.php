<div class="container py-10 sm:py-16">
    <form method="POST" wire:submit="submit" id="reset"
        class="mx-auto w-full max-w-[460px] px-panel p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex flex-col items-center text-center gap-3 pb-2 border-b border-neutral">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <div>
                <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.reset_password') }}</h1>
                <p class="text-xs sm:text-sm text-muted mt-1.5">
                    Masukkan email akun {{ config('app.name', 'EterHost') }} kamu untuk menerima tautan reset password.
                </p>
            </div>
        </div>

        <x-form.input
            name="email"
            type="email"
            :label="__('general.input.email')"
            :placeholder="__('general.input.email_placeholder')"
            wire:model="email"
            required
        />

        <x-captcha :form="'reset'" />

        <x-button.primary class="w-full px-btn-gold" type="submit">
            <span>{{ __('auth.reset_password') }}</span>
        </x-button.primary>

        <div class="text-center pt-3 border-t border-neutral text-sm text-muted">
            <a class="font-bold text-[#F5BA26] hover:underline" href="{{ route('login') }}" wire:navigate>
                Kembali ke halaman masuk
            </a>
        </div>
    </form>
</div>
