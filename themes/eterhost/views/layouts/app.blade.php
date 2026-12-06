@php
    $appName = config('app.name', 'EterHost');
    $defaultSeoDesc = theme(
        'seo_description',
        'EterHost oleh EterShop: hosting server Minecraft Indonesia & Singapore anti-lag NVMe Gen4. Support PaperMC, Purpur, Forge, Fabric & Bedrock. Bayar QRIS langsung aktif!'
    );

    $pageTitle = isset($title) && trim((string) $title) !== ''
        ? trim((string) $title) . ' | ' . $appName
        : $appName . ' | Hosting Server Minecraft Indonesia & Singapore Anti-Lag';

    $metaDescription = isset($description) && trim(strip_tags((string) $description)) !== ''
        ? \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $description))), 160, '...')
        : $defaultSeoDesc;

    $canonicalUrl = url()->current();
    $ogImage = isset($image) && trim((string) $image) !== ''
        ? $image
        : asset('images/eterhost/nether-og-banner.jpg');

    $isPrivateRoute = request()->routeIs(
        'login',
        'register',
        'password.*',
        'verification.*',
        '2fa*',
        'cart',
        'dashboard',
        'invoices*',
        'services*',
        'tickets*',
        'account*'
    );

    $robotsMeta = $isPrivateRoute ? 'noindex, follow' : 'index, follow, max-image-preview:large';
    $etershopUrl = trim((string) theme('etershop_url', 'https://eterverse.my.id'));
    $discordUrl = trim((string) theme('support_discord_url', ''));
    $igEtershop = trim((string) theme('social_instagram_etershop', 'https://www.instagram.com/etershop.eu'));
    $igEterpedia = trim((string) theme('social_instagram_eterpedia', 'https://www.instagram.com/eterpedia.mc'));
    $threadsEterpedia = trim((string) theme('social_threads_eterpedia', 'https://www.threads.net/@eterpedia.mc'));

    $sameAsLinks = array_values(array_filter([
        $igEtershop,
        $igEterpedia,
        $threadsEterpedia,
        $discordUrl,
    ]));

    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $appName,
        'url' => url('/'),
        'logo' => asset('images/eterhost/eterhost-logo.png'),
        'description' => $defaultSeoDesc,
        'parentOrganization' => [
            '@type' => 'Organization',
            'name' => 'EterShop',
            'url' => $etershopUrl ?: url('/'),
        ],
    ];
    if (!empty($sameAsLinks)) {
        $orgSchema['sameAs'] = $sameAsLinks;
    }

    $webSiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $appName,
        'url' => url('/'),
        'inLanguage' => 'id-ID',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if(in_array(app()->getLocale(), config('app.rtl_locales'))) dir="rtl" @endif class="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $robotsMeta }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    {{-- Open Graph & Social Sharing --}}
    <meta property="og:type" content="{{ request()->routeIs('products.show', 'products.checkout') ? 'product' : 'website' }}">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="{{ $appName }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $appName }} Hosting Server Minecraft Nether Edition">

    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <meta name="theme-color" content="#881B22">

    {{-- Fonts: Bricolage Grotesque (Fun Playful Headings) + Plus Jakarta Sans (Clean Body) + Pixelify Sans (Brand Crest) + JetBrains Mono (Prices/IP) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=JetBrains+Mono:wght@500;600;700&family=Pixelify+Sans:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @livewireStyles
    @vite(['themes/' . config('settings.theme') . '/js/app.js', 'themes/' . config('settings.theme') . '/css/app.css'], config('settings.theme'))
    @include('layouts.colors')

    @if (config('settings.favicon'))
        <link rel="icon" href="{{ Storage::url(config('settings.favicon')) }}">
    @else
        <link rel="icon" type="image/png" href="{{ asset('images/eterhost/eterhost-favicon.png') }}">
    @endif

    @stack('seo')

    {{-- Global Structured Data (Organization & WebSite) --}}
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($webSiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('seo-schema')

    {!! hook('head') !!}
</head>

<body class="w-full min-h-screen flex flex-col antialiased selection:bg-[#F5BA26]/30 selection:text-base"
    style="background-color: var(--nether-bg); color: var(--nether-ink);"
    x-data="{
        theme: $persist('dark').as('theme_mode'),
        systemDark: window.matchMedia('(prefers-color-scheme: dark)').matches,
        init() {
            this.syncRoot();
            this.$watch('theme', () => this.syncRoot());
            window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
                this.systemDark = e.matches;
                this.syncRoot();
            });
        },
        syncRoot() {
            document.documentElement.classList.toggle('dark', this.isDark);
        },
        get isDark() {
            return this.theme === 'dark' || (this.theme === 'system' && this.systemDark);
        }
    }"
    :class="{'dark': isDark}"
>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[100] px-btn px-btn-gold">
        Lewati ke konten utama
    </a>

    {!! hook('body') !!}
    <x-navigation />
    <div class="w-full flex flex-grow">
        @if (isset($sidebar) && $sidebar)
            <x-navigation.sidebar :title="$title ?? ''" />
        @endif
        <div class="{{ (isset($sidebar) && $sidebar) ? 'md:ml-64 rtl:ml-0 rtl:md:mr-64' : '' }} flex flex-col flex-grow overflow-x-clip">
            <main id="main-content" class="mt-[68px] grow pb-24 lg:pb-14">
                {{ $slot }}
            </main>
            <x-notification />
            <x-confirmation />
            <div class="flex">
                <x-navigation.footer />
            </div>
        </div>
        <x-impersonating />
    </div>
    @livewireScriptConfig
    {!! hook('footer') !!}
</body>

</html>
