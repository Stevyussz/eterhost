<div class="container py-10 sm:py-16">
    <form method="POST" wire:submit="submit" id="login"
        class="mx-auto w-full max-w-[460px] px-panel p-6 sm:p-8 flex flex-col gap-5">
        <div class="flex flex-col items-center text-center gap-3 pb-2 border-b border-neutral">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <div>
                <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.sign_in_title') }}</h1>
                <p class="text-xs sm:text-sm text-muted mt-1.5 leading-relaxed">
                    Kelola server Minecraft, bayar tagihan QRIS, dan buka Panel Kontrol dari satu akun {{ config('app.name', 'EterHost') }}.
                </p>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <x-form.input
                name="email"
                type="email"
                :label="__('general.input.email')"
                :placeholder="__('general.input.email_placeholder')"
                wire:model="email"
                hideRequiredIndicator
                required
                autocomplete="email webauthn"
            />
            <x-form.input
                name="password"
                type="password"
                :label="__('general.input.password')"
                :placeholder="__('general.input.password_placeholder')"
                required
                hideRequiredIndicator
                wire:model="password"
                autocomplete="current-password"
            />

            <div class="flex items-center justify-between gap-2 text-sm">
                <x-form.checkbox name="remember" :label="__('auth.remember_me')" wire:model="remember" />
                <a class="text-xs sm:text-sm font-semibold text-[#F5BA26] hover:underline shrink-0"
                    href="{{ route('password.request') }}" wire:navigate>
                    {{ __('auth.forgot_password') }}
                </a>
            </div>
        </div>

        <x-captcha :form="'login'" />

        <x-button.primary class="w-full px-btn-gold" type="submit">
            <span>{{ __('auth.sign_in') }}</span>
            <x-pixel-icon name="arrow-right" size="13" />
        </x-button.primary>

        {!! hook('auth.login') !!}

        @php $hasOauth = config('settings.oauth_github') || config('settings.oauth_google') || config('settings.oauth_discord'); @endphp
        <div x-data="passkeyLogin" x-cloak @if (!$hasOauth) x-show="supported" @endif class="flex flex-col items-center">
            <div class="my-3 flex items-center gap-3 w-full">
                <span aria-hidden="true" class="h-px grow bg-neutral"></span>
                <span class="text-xs font-semibold text-muted">{{ __('auth.or_sign_in_with') }}</span>
                <span aria-hidden="true" class="h-px grow bg-neutral"></span>
            </div>
            <div class="flex flex-row flex-wrap justify-center mt-1 gap-2.5 w-full">
                <button type="button" x-show="supported" x-on:click="signIn" x-bind:disabled="loading"
                    class="px-btn px-btn-obsidian px-btn-sm flex-1 min-w-[160px]">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.8-9.8"/><path d="m18 5 3 3"/><path d="m15 8 2 2"/></svg>
                    <span x-show="!loading">{{ __('auth.sign_in_with_passkey') }}</span>
                    <span x-show="loading">{{ __('auth.passkey_signing_in') }}</span>
                </button>
                @foreach (['github', 'google', 'discord'] as $provider)
                    @if (config('settings.oauth_' . $provider))
                        <a href="{{ route('oauth.redirect', $provider) }}"
                            class="px-btn px-btn-obsidian px-btn-sm flex-1 min-w-[130px]">
                            <img src="/assets/images/{{ $provider }}-dark.svg" alt="{{ $provider }}" class="size-4">
                            <span>{{ __(ucfirst($provider)) }}</span>
                        </a>
                    @endif
                @endforeach
            </div>
            <p x-show="error" x-text="error" role="alert" class="mt-2 text-xs font-semibold text-error"></p>
        </div>

        @if(!config('settings.registration_disabled', false))
            <div class="text-center pt-4 border-t border-neutral text-sm text-muted">
                {{ __('auth.dont_have_account') }}
                <a class="font-bold text-[#F5BA26] hover:underline ml-1" href="{{ route('register') }}" wire:navigate>
                    {{ __('auth.sign_up') }}
                </a>
            </div>
        @endif
    </form>
</div>
