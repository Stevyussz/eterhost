<div class="px-panel p-5 flex flex-col gap-4">
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="px-slot size-11 grid place-items-center shrink-0">
                <x-pixel-sprite name="blaze" size="28" />
            </div>
            <div>
                <h3 class="font-pixel text-base font-bold text-base">Asisten Diagnosa Minecraft</h3>
                <p class="text-xs text-muted">Analisa cepat crash log server atau saran mod/plugin.</p>
            </div>
        </div>
        <span class="px-chip shrink-0">
            Sisa {{ $remainingQuota }}/{{ $limitPerHour }} jam ini
        </span>
    </div>

    <div class="grid grid-cols-2 gap-2.5">
        <button type="button" wire:click="$set('mode', 'crash_log')"
            aria-pressed="{{ $mode === 'crash_log' ? 'true' : 'false' }}"
            class="px-slot px-3 py-2 font-pixel text-xs font-bold cursor-pointer {{ $mode === 'crash_log' ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
            Diagnosa Crash Log
        </button>
        <button type="button" wire:click="$set('mode', 'mod_advice')"
            aria-pressed="{{ $mode === 'mod_advice' ? 'true' : 'false' }}"
            class="px-slot px-3 py-2 font-pixel text-xs font-bold cursor-pointer {{ $mode === 'mod_advice' ? 'is-selected text-[#F5BA26]' : 'text-muted' }}">
            Saran Plugin / Mod
        </button>
    </div>

    <form wire:submit="analyze" class="flex flex-col gap-3">
        <div>
            <textarea wire:model="input" rows="4" maxlength="4000"
                class="px-input text-xs font-mono"
                placeholder="{{ $mode === 'crash_log' ? 'Tempel bagian error / crash log dari console Pterodactyl (maks 4000 karakter)...' : 'Contoh: Rekomendasi plugin anti-lag untuk PaperMC 1.21 dengan 20 pemain...' }}"></textarea>
            <div class="flex justify-between items-center mt-1.5 text-[11px] text-muted">
                <span>Maksimal 4.000 karakter</span>
                @error('input')
                    <span class="text-error font-semibold">{{ $message }}</span>
                @enderror
            </div>
        </div>

        @if ($errorMessage)
            <div class="px-slot p-3 text-xs text-error">
                {{ $errorMessage }}
            </div>
        @endif

        <div class="flex items-center gap-2.5">
            <x-button.primary type="submit" wire:target="analyze" class="px-btn-gold px-btn-sm">
                <span>{{ $mode === 'crash_log' ? 'Analisa Crash Log' : 'Minta Rekomendasi' }}</span>
            </x-button.primary>
            @if ($answer || $input)
                <button type="button" wire:click="clearResult" class="px-btn px-btn-obsidian px-btn-sm">
                    Bersihkan
                </button>
            @endif
        </div>
    </form>

    @if ($answer)
        <div class="px-slot p-4 text-xs sm:text-sm text-base prose dark:prose-invert prose-sm max-w-none leading-relaxed">
            {!! Str::markdown($answer, ['allow_unsafe_links' => false, 'html_input' => 'strip']) !!}
        </div>
    @endif
</div>
