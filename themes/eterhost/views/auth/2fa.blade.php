<section class="container py-10 sm:py-16">
    <div class="mx-auto w-full max-w-[460px] px-panel p-6 sm:p-8 flex flex-col items-center text-center gap-5">
        <div class="flex flex-col items-center gap-3 pb-3 border-b border-neutral w-full">
            <x-logo class="w-14 h-14 drop-shadow-[0_4px_8px_rgba(0,0,0,0.55)]" />
            <h1 class="px-title text-2xl sm:text-3xl text-base">{{ __('auth.verify_2fa') }}</h1>
            <p class="text-xs sm:text-sm text-muted">
                {{ __('account.input.two_factor_code') }}
            </p>
        </div>

        <form method="POST"
            x-on:submit.prevent="submit"
            x-data="{
                isNumber(value) { return value.match(/^[0-9]$/g); },
                getCode() {
                    return [
                        $refs.num1.value, $refs.num2.value, $refs.num3.value,
                        $refs.num4.value, $refs.num5.value, $refs.num6.value
                    ].join('');
                },
                submit() {
                    let code = this.getCode();
                    $wire.set('code', code, false);
                    $wire.verify();
                },
                fillInputs(val) {
                    $refs.num1.value = val[0] || '';
                    $refs.num2.value = val[1] || '';
                    $refs.num3.value = val[2] || '';
                    $refs.num4.value = val[3] || '';
                    $refs.num5.value = val[4] || '';
                    $refs.num6.value = val[5] || '';
                },
                handlePaste(e) {
                    let num = e.clipboardData.getData('text/plain').trim();
                    if (num.length === 6 && num.match(/^[0-9]+$/g)) {
                        e.preventDefault();
                        this.fillInputs(num);
                        this.submit();
                    }
                },
                handleAutofill(e) {
                    let val = e.target.value;
                    if (val.length === 6) {
                        this.fillInputs(val);
                        this.submit();
                    } else {
                        if (val.length > 1) e.target.value = val.charAt(0);
                        if (this.isNumber(e.target.value)) $refs.num2.focus();
                        else e.target.value = '';
                    }
                }
            }"
            class="w-full space-y-5"
        >
            <div class="inline-flex items-center justify-center gap-2" wire:ignore>
                <input
                    x-ref="num1"
                    id="otp-input"
                    autocomplete="one-time-code"
                    x-on:input="handleAutofill($event)"
                    x-on:paste="handlePaste"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    autofocus
                    class="px-input !w-10 !px-0 text-center font-mono font-bold text-base"
                />
                <input x-ref="num2" x-on:input="isNumber($refs.num2.value) ? $refs.num3.focus() : $refs.num2.value = ''" x-on:keydown.backspace="$refs.num2.value === '' ? $refs.num1.focus() : null" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" class="px-input !w-10 !px-0 text-center font-mono font-bold text-base" />
                <input x-ref="num3" x-on:input="isNumber($refs.num3.value) ? $refs.num4.focus() : $refs.num3.value = ''" x-on:keydown.backspace="$refs.num3.value === '' ? $refs.num2.focus() : null" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" class="px-input !w-10 !px-0 text-center font-mono font-bold text-base" />

                <span class="text-sm font-bold text-muted">-</span>

                <input x-ref="num4" x-on:input="isNumber($refs.num4.value) ? $refs.num5.focus() : $refs.num4.value = ''" x-on:keydown.backspace="$refs.num4.value === '' ? $refs.num3.focus() : null" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" class="px-input !w-10 !px-0 text-center font-mono font-bold text-base" />
                <input x-ref="num5" x-on:input="isNumber($refs.num5.value) ? $refs.num6.focus() : $refs.num5.value = ''" x-on:keydown.backspace="$refs.num5.value === '' ? $refs.num4.focus() : null" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" class="px-input !w-10 !px-0 text-center font-mono font-bold text-base" />
                <input x-ref="num6" x-on:input="if(isNumber($refs.num6.value)) { if(getCode().length === 6) submit(); } else { $refs.num6.value = '' }" x-on:keydown.backspace="$refs.num6.value === '' ? $refs.num5.focus() : null" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="1" class="px-input !w-10 !px-0 text-center font-mono font-bold text-base" />
            </div>

            @error('code')
                <p class="text-xs font-semibold text-error">{{ $message }}</p>
            @enderror

            <x-button.primary type="submit" class="w-full px-btn-gold">
                <span>{{ __('auth.verify') }}</span>
            </x-button.primary>
        </form>
    </div>
</section>
