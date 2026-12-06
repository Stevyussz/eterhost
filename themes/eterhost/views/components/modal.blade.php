@props([
    'title' => '',
    'closable' => true,
    'closeTrigger' => '',
    'open' => false,
    'width' => 'max-w-3xl'
])
<div x-data="{ open: {{ $open ? 'true' : 'false' }} }">
    <template x-teleport="body">
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-black/75 p-4"
            x-show="open" x-cloak>
            <div class="px-6 py-5 w-full mx-auto text-left px-panel max-h-[calc(100vh-2rem)] overflow-y-auto {{ $width }}"
                x-transition.opacity.duration.120ms>
                <div class="flex justify-between items-center gap-4 pb-3 border-b border-neutral">
                    <h2 class="font-pixel text-2xl font-bold text-base">{{ $title }}</h2>
                    @if ($closable && !$closeTrigger)
                        <button type="button" @click="open = false" class="px-btn px-btn-obsidian px-btn-sm" aria-label="Tutup modal">
                            <x-pixel-icon name="close" size="14" />
                        </button>
                    @elseif ($closable && $closeTrigger)
                        {{ $closeTrigger }}
                    @endif
                </div>
                <div class="mt-4">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </template>
</div>
