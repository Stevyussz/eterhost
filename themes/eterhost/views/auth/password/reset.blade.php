<div class="container py-10 sm:py-16">
    <form method="POST" wire:submit="submit" id="reset"
        class="mx-auto w-full max-w-[460px] px-panel p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex flex-col items-center text-center gap-3 pb-3 border-b border-neutral">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.reset_password') }}</h1>
        </div>

        <div class="flex flex-col gap-4">
            <x-form.input name="email" type="email" :label="__('general.input.email')" :placeholder="__('general.input.email_placeholder')" wire:model="email" required disabled />
            <x-form.input name="password" type="password" :label="__('general.input.password')" :placeholder="__('general.input.password_placeholder')" wire:model="password" required />
            <x-form.input name="password_confirm" type="password" :label="__('general.input.password_confirmation')" :placeholder="__('general.input.password_confirmation_placeholder')" wire:model="password_confirmation" required />
        </div>

        <x-captcha :form="'reset'" />

        <x-button.primary class="w-full px-btn-gold" type="submit">
            <span>{{ __('auth.reset_password') }}</span>
            <x-pixel-icon name="arrow-right" size="13" />
        </x-button.primary>
    </form>
</div>
