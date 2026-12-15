@php
    $siteName = config('site.name');
    $church = $siteChurch ?? null;
    $asset = fn (string $path): string => '/site/'.$path.'?v='.@filemtime(public_path('site/'.$path));
    $visit = route('site.join');
    $address = $church ? collect([$church->address, $church->quartier, $church->commune, $church->city])->filter()->unique()->implode(', ') : null;
    $service = $church ? collect([$church->main_service_day, $church->main_service_time])->filter()->implode(' · ') : null;
    $socialLinks = array_filter([
        'Facebook' => $church?->facebook_url ?: ($siteSocial['facebook_url'] ?? null),
        'YouTube' => $church?->youtube_url ?: ($siteSocial['youtube_url'] ?? null),
        'Instagram' => $church?->instagram_url,
        'TikTok' => $church?->tiktok_url ?: ($siteSocial['tiktok_url'] ?? null),
    ]);
    $nav = [
        ['home', 'À la une', 'home'],
        ['site.news.index', 'Actualités', 'site.news.*|site.articles.*'],
        ['site.faith', 'Foi', 'site.faith|site.meditations.*'],
        ['site.events.index', 'Événements', 'site.events.*'],
        ['site.media.index', 'Médias', 'site.media.*'],
        [$church ? 'site.church' : 'site.churches.index', 'Mon église', 'site.church*'],
    ];
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')).' · RevConnect' : 'RevConnect · '.$siteName }}</title>
    <meta name="description" content="@yield('description', 'RevConnect, actualités, événements et ressources spirituelles de l’Église Foursquare Niangon Révélation.')">
    <meta name="theme-color" content="#171717">
    <meta property="og:site_name" content="RevConnect">
    <meta property="og:title" content="@yield('title', 'RevConnect')">
    <meta property="og:description" content="@yield('description', 'Le média chrétien de l’Église Foursquare Niangon Révélation.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/assets/brand/revconnect-logo.png">
    <link rel="preload" href="/site/fonts/baskervville.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/site/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $asset('site.css') }}">
    <script>document.documentElement.classList.add('js');if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)document.documentElement.classList.add('motion');</script>
    <script src="{{ $asset('site.js') }}" defer></script>
    @stack('head')
</head>
<body class="@yield('body_class')">
<a class="skip" href="#contenu">Aller au contenu</a>

<header class="rev-header" data-header>
    <div class="rev-topbar">
        <div class="rev-container">
            <time datetime="{{ now()->toDateString() }}">{{ now()->locale('fr')->translatedFormat('l d F Y') }}</time>
            <div class="rev-topbar-links">
                @foreach ($socialLinks as $label => $url)<a href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a>@endforeach
                @if (config('site.play_store_url'))<a href="{{ config('site.play_store_url') }}" rel="noopener" target="_blank">Application mobile</a>@endif
                <a class="rev-join" href="{{ $visit }}">Nous rejoindre</a>
            </div>
        </div>
    </div>
    <div class="rev-header-shell rev-container">
        <div class="rev-brand-row">
            <button class="rev-icon-button rev-menu-button" type="button" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu" data-menu-toggle><span aria-hidden="true"><i></i><i></i></span></button>
            <a class="rev-wordmark" data-brand="revconnect" href="{{ route('home') }}" aria-label="RevConnect, accueil"><strong>Rev</strong><span>Connect</span></a>
            <button class="rev-icon-button rev-search-button" type="button" aria-label="Rechercher" data-search-open><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button>
        </div>
        <nav class="rev-main-nav" aria-label="Navigation principale">
            @foreach ($nav as [$route, $label, $pattern])
                <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>

<div class="rev-drawer" id="menu" data-menu hidden>
    <div class="rev-drawer-panel">
        <div class="rev-drawer-head"><span class="rev-wordmark"><strong>Rev</strong><span>Connect</span></span><button type="button" aria-label="Fermer le menu" data-menu-close>Fermer</button></div>
        <nav aria-label="Menu mobile">
            @foreach ($nav as [$route, $label])<a href="{{ route($route) }}">{{ $label }}</a>@endforeach
            <a href="{{ route('site.discover.index') }}">Découvrir</a>
            <a href="{{ route('site.departments') }}">Départements</a>
            <a href="{{ route('site.pastoral') }}">Pastorat</a>
            <a href="{{ route('site.dossiers') }}">Dossiers</a>
            <a href="{{ route('site.churches.index') }}">Nos églises</a>
        </nav>
    </div>
</div>

<div class="rev-search" data-search hidden>
    <form action="{{ route('site.news.index') }}" method="get" role="search">
        <label for="rev-search-input">Rechercher sur RevConnect</label>
        <div><input id="rev-search-input" name="q" type="search" placeholder="Actualités, événements, enseignements…"><button type="submit">Rechercher</button></div>
        <button class="rev-search-close" type="button" data-search-close>Fermer</button>
    </form>
</div>

<main id="contenu">@yield('content')</main>

<footer class="rev-footer">
    <div class="rev-container rev-footer-grid">
        <div class="rev-footer-brand"><a class="rev-logo rev-logo--footer" href="{{ route('home') }}"><img src="/assets/brand/revconnect-logo.png" alt="RevConnect" width="150" height="78"></a><p>Le portail officiel de l’Église Foursquare Niangon Révélation.</p></div>
        <div><h2>Rubriques</h2><a href="{{ route('site.news.index') }}">Actualités</a><a href="{{ route('site.faith') }}">Foi et spiritualité</a><a href="{{ route('site.events.index') }}">Événements</a><a href="{{ route('site.media.index') }}">Médias</a></div>
        <div><h2>{{ $church ? 'Notre église' : 'Nos implantations' }}</h2>@if ($church)<p>{{ $address }}</p>@if ($service)<p>Culte : {{ $service }}</p>@endif @if ($church->official_email)<a href="mailto:{{ $church->official_email }}">{{ $church->official_email }}</a>@endif @else<a href="{{ route('site.churches.index') }}">Trouver une église</a>@endif</div>
        <div><h2>Newsletter</h2><p>Recevez l’essentiel de la vie de l’église.</p><a class="rev-outline-button" href="mailto:{{ $church?->official_email ?? config('mail.from.address') }}?subject=Inscription%20newsletter">S’inscrire</a></div>
    </div>
    <div class="rev-container rev-footer-bottom"><p>© {{ now()->year }} RevConnect</p><nav aria-label="Liens légaux"><a href="/legal">Mentions légales</a><a href="/privacy">Confidentialité</a><a href="/cookies">Cookies</a></nav></div>
</footer>
</body>
</html>
