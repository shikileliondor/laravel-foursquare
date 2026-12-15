@extends('site.layout')
@section('description', 'RevConnect, le média chrétien de l’Église Foursquare Niangon Révélation : actualités, foi, événements et enseignements.')
@section('body_class', 'rev-home')
@php
    $lead = $news->first();
    $latest = $news->skip(1)->take(5);
    $secondary = $news->skip(1)->take(3);
    $newsGrid = $news->skip(4)->take(4);
    $formatDate = fn ($date) => $date?->locale('fr')->translatedFormat('d M Y');
    $category = fn ($item) => $item?->category?->name ?? ($item?->church ? 'Vie de l’église' : 'Actualités');
@endphp

@section('content')
<div class="rev-page">
    <section class="rev-lead rev-container" aria-labelledby="headline-title">
        <div class="rev-section-kicker"><span>À la une</span><time datetime="{{ now()->toDateString() }}">{{ now()->locale('fr')->translatedFormat('l d F Y') }}</time></div>
        <div class="rev-lead-grid">
            @if ($lead)
                <article class="rev-headline">
                    <a href="{{ route('site.articles.show', $lead->slug) }}" class="rev-headline-media">
                        @if ($lead->cover)<img src="{{ $lead->cover->url() }}" alt="" fetchpriority="high">@endif
                    </a>
                    <div class="rev-headline-copy">
                        <p class="rev-category">{{ $category($lead) }}</p>
                        <h1 id="headline-title"><a href="{{ route('site.articles.show', $lead->slug) }}">{{ $lead->title }}</a></h1>
                        @if ($lead->excerpt)<p>{{ $lead->excerpt }}</p>@endif
                        <time datetime="{{ $lead->published_at?->toDateString() }}">{{ $formatDate($lead->published_at) }}</time>
                    </div>
                </article>
            @endif

            <aside class="rev-latest" aria-labelledby="latest-title">
                <h2 id="latest-title">Dernières actualités</h2>
                @forelse ($latest as $item)
                    <article>
                        <p class="rev-category">{{ $category($item) }}</p>
                        <h3><a href="{{ route('site.articles.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        <time datetime="{{ $item->published_at?->toDateString() }}">{{ $formatDate($item->published_at) }}</time>
                    </article>
                @empty
                    <p class="rev-muted">Les prochaines publications apparaîtront ici.</p>
                @endforelse
            </aside>
        </div>

        @if ($secondary->isNotEmpty())
            <div class="rev-secondary-grid">
                @foreach ($secondary as $item)
                    <article class="rev-story rev-story--horizontal">
                        @if ($item->cover)<a href="{{ route('site.articles.show', $item->slug) }}"><img src="{{ $item->cover->thumbUrl() }}" alt="" loading="lazy"></a>@endif
                        <div><p class="rev-category">{{ $category($item) }}</p><h3><a href="{{ route('site.articles.show', $item->slug) }}">{{ $item->title }}</a></h3></div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    @if ($newsGrid->isNotEmpty())
        <section class="rev-section rev-container" aria-labelledby="news-title">
            <div class="rev-section-head"><h2 id="news-title">Actualités</h2><a href="{{ route('site.news.index') }}">Toutes les actualités <span aria-hidden="true">→</span></a></div>
            <div class="rev-news-grid">
                @foreach ($newsGrid as $item)
                    <article class="rev-story">
                        @if ($item->cover)<a href="{{ route('site.articles.show', $item->slug) }}"><img src="{{ $item->cover->thumbUrl() }}" alt="" loading="lazy"></a>@endif
                        <p class="rev-category">{{ $category($item) }}</p>
                        <h3><a href="{{ route('site.articles.show', $item->slug) }}">{{ $item->title }}</a></h3>
                        @if ($item->excerpt)<p>{{ str($item->excerpt)->limit(125) }}</p>@endif
                        <time datetime="{{ $item->published_at?->toDateString() }}">{{ $formatDate($item->published_at) }}</time>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($verse)
        <section class="rev-verse" aria-labelledby="verse-title">
            <div class="rev-container rev-verse-inner">
                <p class="rev-category" id="verse-title">Verset du jour</p>
                <blockquote>« {{ $verse->text }} »</blockquote>
                <p><strong>{{ $verse->reference }}</strong>@if ($verse->bible_version) · {{ $verse->bible_version }}@endif</p>
                <div class="rev-verse-actions"><button type="button" data-share-text="{{ $verse->text }} — {{ $verse->reference }}">Partager</button><a href="{{ route('site.meditations.index') }}">Lire les méditations</a></div>
            </div>
        </section>
    @endif

    @if ($events->isNotEmpty())
        <section class="rev-section rev-container" aria-labelledby="agenda-title">
            <div class="rev-section-head"><h2 id="agenda-title">Agenda</h2><a href="{{ route('site.events.index') }}">Calendrier complet <span aria-hidden="true">→</span></a></div>
            <div class="rev-agenda">
                @foreach ($events as $event)
                    <article>
                        <time datetime="{{ $event->start_at->toDateString() }}"><strong>{{ $event->start_at->format('d') }}</strong><span>{{ $event->start_at->locale('fr')->translatedFormat('M') }}</span></time>
                        <div><p class="rev-category">{{ $event->category?->name ?? 'Événement' }}</p><h3><a href="{{ route('site.events.show', $event->slug) }}">{{ $event->title }}</a></h3><p>{{ collect([$event->start_at->format('H:i'), $event->venue_name ?: $event->commune])->filter()->implode(' · ') }}</p></div>
                        <a class="rev-outline-button" href="{{ route('site.events.show', $event->slug) }}">Voir</a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($meditation)
        <section class="rev-section rev-faith" aria-labelledby="faith-title">
            <div class="rev-container rev-faith-grid">
                <div class="rev-faith-copy"><p class="rev-category">Foi et spiritualité</p><h2 id="faith-title">Nourrir sa foi, chaque jour</h2><h3>{{ $meditation->title }}</h3><p>{{ $meditation->excerpt(220) }}</p><a class="rev-solid-button" href="{{ route('site.meditations.show', $meditation->id) }}">Lire la méditation</a></div>
                @if ($meditation->image)<img src="{{ $meditation->image->url() }}" alt="" loading="lazy">@endif
            </div>
        </section>
    @endif

    @if ($lead)
        <section class="rev-tv" aria-labelledby="tv-title">
            <div class="rev-container">
                <div class="rev-section-head rev-section-head--dark"><div><p class="rev-category">En vidéo</p><h2 id="tv-title">RevConnect TV</h2></div><a href="{{ route('site.news.index') }}">Voir tous les médias <span aria-hidden="true">→</span></a></div>
                <article class="rev-tv-feature">
                    @if ($lead->cover)<img src="{{ $lead->cover->url() }}" alt="" loading="lazy">@endif
                    <div><p class="rev-category">Message à la une</p><h3>{{ $lead->title }}</h3><a href="{{ route('site.articles.show', $lead->slug) }}">Découvrir le contenu</a></div>
                </article>
            </div>
        </section>
    @endif

    @if ($siteChurch)
        <section class="rev-section rev-container rev-church" aria-labelledby="church-title">
            <div><p class="rev-category">Mon église</p><h2 id="church-title">Découvrir Niangon Révélation</h2><p>{{ $siteChurch->description ?: 'Une communauté de foi, de communion et de service au cœur de Niangon.' }}</p><a class="rev-solid-button" href="{{ route('site.church') }}">Découvrir notre église</a></div>
            <dl><div><dt>Culte principal</dt><dd>{{ collect([$siteChurch->main_service_day, $siteChurch->main_service_time])->filter()->implode(' · ') }}</dd></div><div><dt>Localisation</dt><dd>{{ collect([$siteChurch->quartier, $siteChurch->commune])->filter()->implode(', ') }}</dd></div><div><dt>Pasteur</dt><dd>{{ $siteChurch->pastor_name ?: 'Équipe pastorale' }}</dd></div></dl>
        </section>
    @endif
</div>
@endsection
