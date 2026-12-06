@props([
    'name',
    'label' => null,
    'required' => false,
    'divClass' => null,
    'class' => null,
    'placeholder' => null,
    'id' => null,
    'type' => null,
    'hideRequiredIndicator' => false,
    'dirty' => false,
])
<fieldset class="flex flex-col w-full gap-1.5 {{ $divClass ?? '' }}">
    @if ($label)
        <label for="{{ $id ?? $name }}" class="text-sm font-semibold text-base">
            {{ $label }}
            @if ($required && !$hideRequiredIndicator)
                <span class="text-[#F5BA26]">*</span>
            @endif
        </label>
    @endif
    <input
        type="{{ $type ?? 'text' }}"
        id="{{ $id ?? $name }}"
        name="{{ $name }}"
        class="{{ $type === 'color' ? 'h-11 w-full bg-background border border-neutral cursor-pointer' : 'px-input' }} disabled:opacity-60 disabled:cursor-not-allowed {{ $class ?? '' }}"
        placeholder="{{ $placeholder ?? ($label ?? '') }}"
        @if ($dirty && isset($attributes['wire:model'])) wire:dirty.class="!outline-[#F5BA26]" @endif
        {{ $attributes->except(['placeholder', 'label', 'id', 'name', 'type', 'class', 'divClass', 'required', 'hideRequiredIndicator', 'dirty']) }}
        @required($required)
    />
    @error($name)
        <p class="text-error text-xs font-medium">{{ $message }}</p>
    @enderror
</fieldset>
