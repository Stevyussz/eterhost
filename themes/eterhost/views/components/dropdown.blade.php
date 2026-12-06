@props([
    'width' => null,
    'content' => null,
    'trigger' => null,
    'showArrow' => true,
])
<div class="relative" x-data="{ open: false, adjustWidth: 0 }" x-init="$watch('open', value => {
    if (value) {
        adjustWidth = 0;
        $nextTick(() => {
            let dropdown = $refs.dropdown;
            let rect = dropdown.getBoundingClientRect();
            let windowWidth = window.innerWidth;
            adjustWidth = rect.right > windowWidth ? rect.width - 40 : 0;
        });
    }
})">
    <button
        type="button"
        class="flex flex-row items-center gap-1 px-2 py-1 text-sm font-pixel font-semibold whitespace-nowrap text-current hover:opacity-90 cursor-pointer"
        x-on:click="open = !open"
        :aria-expanded="open"
    >
        {{ $trigger }}
        @if($showArrow)
            <x-pixel-icon name="chevron" size="11" class="hidden md:inline-block transition-transform duration-150" x-bind:class="{ 'rotate-180': open }" />
        @endif
    </button>

    <div
        x-ref="dropdown"
        class="absolute mt-2.5 {{ $width ?? 'w-52' }} p-2 px-panel z-40 text-base"
        x-bind:style="{ left: `-${adjustWidth}px` }"
        x-show="open"
        x-transition.opacity.duration.120ms
        x-on:click.outside="open = false"
        x-cloak
    >
        {{ $content }}
    </div>
</div>
