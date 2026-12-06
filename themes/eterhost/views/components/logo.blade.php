@php
    $lightLogo = config('settings.logo');
    $darkLogo = config('settings.logo_dark');
    $defaultLogo = asset('images/eterhost/eterhost-logo.png');
@endphp

@if ($lightLogo && $darkLogo)
    <img src="{{ Storage::url($lightLogo) }}" alt="{{ config('app.name', 'EterHost') }}" {{ $attributes->merge(['class' => 'w-auto inline-block dark:hidden']) }}>
    <img src="{{ Storage::url($darkLogo) }}" alt="{{ config('app.name', 'EterHost') }}" {{ $attributes->merge(['class' => 'w-auto hidden dark:inline-block']) }}>
@elseif ($lightLogo)
    <img src="{{ Storage::url($lightLogo) }}" alt="{{ config('app.name', 'EterHost') }}" {{ $attributes->merge(['class' => 'w-auto inline-block']) }}>
@elseif ($darkLogo)
    <img src="{{ Storage::url($darkLogo) }}" alt="{{ config('app.name', 'EterHost') }}" {{ $attributes->merge(['class' => 'w-auto inline-block']) }}>
@else
    <img src="{{ $defaultLogo }}" alt="{{ config('app.name', 'EterHost') }}" {{ $attributes->merge(['class' => 'w-auto inline-block object-contain']) }}>
@endif
