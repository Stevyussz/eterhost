<div class="container py-10 sm:py-16">
    <form method="POST" wire:submit.prevent="submit" id="register"
        class="mx-auto w-full max-w-[640px] px-panel-gold p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex flex-col items-center text-center gap-3 pb-3 border-b border-neutral">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <div>
                <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.sign_up_title') }}</h1>
                <p class="text-xs sm:text-sm text-[#DECFC6] mt-1.5 max-w-md leading-relaxed">
                    Cukup 1 akun {{ config('app.name', 'EterHost') }} untuk pesan server Minecraft, bayar QRIS otomatis, sekaligus akses Panel Kontrol Server.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-form.input
                name="first_name"
                type="text"
                :label="__('general.input.first_name')"
                :placeholder="__('general.input.first_name_placeholder')"
                wire:model="first_name"
                required
            />
            <x-form.input
                name="last_name"
                type="text"
                :label="__('general.input.last_name')"
                :placeholder="__('general.input.last_name_placeholder')"
                wire:model="last_name"
                required
            />

            <x-form.input
                name="email"
                type="email"
                :label="__('general.input.email')"
                :placeholder="__('general.input.email_placeholder')"
                required
                wire:model="email"
                divClass="md:col-span-2"
            />

            <x-form.input
                name="password"
                type="password"
                :label="__('general.input.password')"
                :placeholder="__('general.input.password_placeholder')"
                wire:model="password"
                required
            />
            <x-form.input
                name="password_confirm"
                type="password"
                :label="__('general.input.password_confirmation')"
                :placeholder="__('general.input.password_confirmation_placeholder')"
                wire:model="password_confirmation"
                required
            />

            <x-form.properties :custom_properties="$custom_properties" :properties="$properties" />

            @if(config('settings.tos'))
                <div class="md:col-span-2 pt-1">
                    <x-form.checkbox wire:model="tos" name="tos" required>
                        {{ __('product.tos') }}
                        <a href="{{ config('settings.tos') }}" target="_blank" class="text-[#F5BA26] hover:underline">
                            {{ __('product.tos_link') }}
                        </a>
                    </x-form.checkbox>
                </div>
            @endif
        </div>

        <x-captcha :form="'register'" />

        <x-button.primary class="w-full px-btn-gold mt-1" type="submit">
            <span>{{ __('auth.sign_up') }}</span>
            <x-pixel-icon name="arrow-right" size="13" />
        </x-button.primary>

        <div class="text-center pt-4 border-t border-neutral text-sm text-muted">
            {{ __('auth.already_have_account') }}
            <a class="font-bold text-[#F5BA26] hover:underline ml-1" href="{{ route('login') }}" wire:navigate>
                {{ __('auth.sign_in') }}
            </a>
        </div>
    </form>
</div>
