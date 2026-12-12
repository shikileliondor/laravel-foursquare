{{-- En-tête de page : fil d'Ariane, grand titre (dernier mot en italique), chapeau. --}}
<header class="page-hero">
    <div class="wrap">
        <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
            <a href="{{ route('home') }}">Accueil</a>
            @foreach ($crumbs ?? [] as $crumbLabel => $crumbUrl)
                <span aria-hidden="true">/</span><a href="{{ $crumbUrl }}">{{ $crumbLabel }}</a>
            @endforeach
            <span aria-hidden="true">/</span><span>{{ $current ?? trim(($title ?? '').' '.($accent ?? '')) }}</span>
        </nav>
        <h1 class="h1" data-split>{{ $title ?? '' }}@isset($accent) <em>{{ $accent }}</em>@endisset</h1>
        @if (filled($lead ?? null))<p class="lead" data-reveal>{{ $lead }}</p>@endif
    </div>
</header>
