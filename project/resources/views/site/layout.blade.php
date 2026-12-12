@php
    $siteName = config('site.name');
    $church = $siteChurch ?? null;
    $brandTop = str_starts_with($siteName, 'Foursquare ') ? 'Église Foursquare' : 'Foursquare';
    $brandName = str_starts_with($siteName, 'Foursquare ') ? \Illuminate\Support\Str::after($siteName, 'Foursquare ') : $siteName;
    $asset = fn (string $path): string => '/site/'.$path.'?v='.@filemtime(public_path('site/'.$path));
    $nav = array_values(array_filter([
        ['home', 'Accueil', 'home'],
        $church ? ['site.church', 'Notre église', 'site.church'] : null,
        ['site.news.index', 'Actualités', 'site.news.*'],
        ['site.events.index', 'Événements', 'site.events.*'],
        ['site.meditations.index', 'Méditations', 'site.meditations.*'],
        ['site.churches.index', 'Églises', 'site.churches.*'],
        ['site.discover.index', 'Découvrir', 'site.discover.*'],
    ]));
    $address = $church ? collect([$church->address, $church->quartier, $church->commune, $church->city])->filter()->unique()->implode(', ') : null;
    $service = $church ? collect([$church->main_service_day, $church->main_service_time])->filter()->implode(' · ') : null;
    $socialLinks = array_filter([
        'Facebook' => $church?->facebook_url ?: ($siteSocial['facebook_url'] ?? null),
        'YouTube' => $church?->youtube_url ?: ($siteSocial['youtube_url'] ?? null),
        'Instagram' => $church?->instagram_url,
        'TikTok' => $church?->tiktok_url ?: ($siteSocial['tiktok_url'] ?? null),
    ]);
    $visit = $church ? route('site.church') : route('site.churches.index');
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ trim($__env->yieldContent('title')) ? trim($__env->yieldContent('title')).' · '.$siteName : $siteName }}</title>
    <meta name="description" content="@yield('description', 'Actualités, événements, méditations et églises de la famille Foursquare en Côte d’Ivoire.')">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="@yield('title', $siteName)">
    <meta property="og:description" content="@yield('description', 'Actualités, événements et méditations Foursquare.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')<meta property="og:image" content="@yield('og_image')">@endif
    <meta name="theme-color" content="#10172b">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/admin/logo.jpg">
    <link rel="preload" href="/site/fonts/baskervville.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/site/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $asset('site.css') }}">
    <script>
        document.documentElement.classList.add('js');
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) document.documentElement.classList.add('motion');
    </script>
    <script src="{{ $asset('site.js') }}" defer></script>
    @stack('head')
</head>
<body class="@yield('body_class')">
<a class="skip" href="#contenu">Aller au contenu</a>

<header class="hd" data-header>
    <div class="wrap hd-in">
        <a class="hd-brand" href="{{ route('home') }}" aria-label="{{ $siteName }}, accueil">
            <img src="/admin/logo.jpg" alt="" width="46" height="46">
            <span class="hd-name"><small>{{ $brandTop }}</small><span>{{ $brandName }}</span></span>
        </a>
        <nav class="hd-nav" aria-label="Raccourcis">
            @foreach (array_slice($nav, 1, 5) as [$route, $label, $pattern])
                <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <a class="btn hd-cta" href="{{ $visit }}">Nous rendre visite</a>
        <a class="burger" href="#menu" role="button" aria-controls="menu" aria-expanded="false" aria-label="Ouvrir le menu" data-menu-toggle>
            <span class="burger-lines" aria-hidden="true"><i></i><i></i><i></i></span>
        </a>
    </div>
</header>

<div class="menu" id="menu" role="dialog" aria-modal="true" aria-label="Menu" data-menu>
    <div class="menu-bg" aria-hidden="true"></div>
    <a class="burger menu-close" href="#" aria-label="Fermer le menu"><span class="burger-lines" aria-hidden="true"><i></i><i></i><i></i></span></a>
    <div class="wrap menu-in">
        <nav class="menu-nav" aria-label="Navigation principale">
            <ol>
                @foreach ($nav as $i => [$route, $label, $pattern])
                    <li>
                        <a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                            <span class="menu-num">{{ sprintf('%02d', $i + 1) }}</span>
                            <span class="menu-label" style="--i: {{ $i }}">{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </nav>
        <div class="menu-side">
            @if ($church)
                <div>
                    <h2>Nous trouver</h2>
                    <p>{{ $church->name }}</p>
                    @if ($address)<p>{{ $address }}</p>@endif
                    @if ($service)<p>Culte : {{ $service }}</p>@endif
                </div>
            @endif
            @if ($church?->secretariat_phone || $church?->official_email)
                <div>
                    <h2>Contact</h2>
                    @if ($tel = \App\Support\SiteFormat::tel($church->secretariat_phone))<p><a href="{{ $tel }}">{{ $church->secretariat_phone }}</a></p>@endif
                    @if ($church->official_email)<p><a href="mailto:{{ $church->official_email }}">{{ $church->official_email }}</a></p>@endif
                </div>
            @endif
            @if ($socialLinks)
                <div>
                    <h2>Suivre</h2>
                    <p class="menu-links">@foreach ($socialLinks as $label => $url)<a href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a>@endforeach</p>
                </div>
            @endif
            <div>
                <h2>Informations</h2>
                <p class="menu-links">
                    <a href="/privacy">Confidentialité</a>
                    <a href="/legal">Mentions légales</a>
                    <a href="/terms">Conditions</a>
                </p>
            </div>
        </div>
    </div>
    @include('site.partials.fq-bar')
</div>

<main id="contenu">
    @yield('content')
</main>

<footer class="ft">
    @include('site.partials.fq-bar')
    <div class="wrap ft-top">
        <div class="ft-brand">
            <img src="/admin/logo.jpg" alt="" width="64" height="64" loading="lazy">
            <strong>{{ $brandTop }}<br><em>{{ $brandName }}</em></strong>
            <p>
                @if ($church?->district){{ $church->district->name }} · @endif
                Église Évangélique Internationale Foursquare Côte d’Ivoire
            </p>
        </div>
        <div>
            <h2>Nous trouver</h2>
            @if ($church)
                <address>
                    {{ $church->name }}@if ($address)<br>{{ $address }}@endif
                    @if ($service)<br>Culte : {{ $service }}@endif
                </address>
            @else
                <p><a href="{{ route('site.churches.index') }}">Annuaire des églises</a></p>
            @endif
        </div>
        <div>
            <h2>Explorer</h2>
            <ul>
                @foreach (array_slice($nav, 1) as [$route, $label])
                    <li><a href="{{ route($route) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h2>Suivre</h2>
            <ul>
                @forelse ($socialLinks as $label => $url)
                    <li><a href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a></li>
                @empty
                    <li><a href="{{ route('site.news.index') }}">Toutes les actualités</a></li>
                @endforelse
                @if ($store = config('site.play_store_url'))<li><a href="{{ $store }}" rel="noopener" target="_blank">Application Android</a></li>@endif
                @if ($apple = config('site.app_store_url'))<li><a href="{{ $apple }}" rel="noopener" target="_blank">Application iPhone</a></li>@endif
            </ul>
        </div>
    </div>
    <p class="ft-word" aria-hidden="true">@php($words = explode(' ', $brandName))@if (count($words) > 1){{ implode(' ', array_slice($words, 0, -1)) }} <em>{{ end($words) }}</em>@else{{ $brandName }}@endif</p>
    <div class="wrap ft-bottom">
        <p>© {{ now()->year }} {{ $siteName }}</p>
        <nav class="ft-legal" aria-label="Informations légales">
            <a href="/privacy">Confidentialité</a>
            <a href="/cookies">Cookies</a>
            <a href="/legal">Mentions légales</a>
            <a href="/terms">Conditions d’utilisation</a>
        </nav>
        <button class="to-top" type="button" data-to-top>Haut de page <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg></span></button>
    </div>
</footer>
</body>
</html>
