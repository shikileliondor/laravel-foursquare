@extends('site.layout')
@section('description', 'Actualités, événements, verset et méditation du jour de '.config('site.name').'.')
@section('body_class', 'has-hero')
@use('App\Support\SiteFormat')
@php
    $siteName = config('site.name');
    $name = str_starts_with($siteName, 'Foursquare ') ? \Illuminate\Support\Str::after($siteName, 'Foursquare ') : $siteName;
    $words = explode(' ', $name);
    $lastWord = count($words) > 1 ? array_pop($words) : null;
    $where = $siteChurch ? ($siteChurch->commune ?: $siteChurch->city) : 'Côte d’Ivoire';
    $visit = $siteChurch ? route('site.church') : route('site.churches.index');
    // Diapositives : les bannières, sinon les actualités illustrées.
    $slides = $banners->filter(fn ($b) => $b->media)->map(fn ($b) => [
        'img' => $b->media->url(),
        'title' => $b->title,
        'text' => $b->subtitle,
        'url' => SiteFormat::bannerUrl($b),
        'label' => $b->button_text ?: 'Découvrir',
        'external' => $b->link_type === 'EXTERNAL',
    ])->values();
    if ($slides->isEmpty()) {
        $slides = $news->filter(fn ($n) => $n->cover)->take(3)->map(fn ($n) => [
            'img' => $n->cover->url(),
            'title' => $n->title,
            'text' => $n->excerpt ? \Illuminate\Support\Str::limit($n->excerpt, 110) : null,
            'url' => route('site.news.show', $n->slug),
            'label' => 'Lire l’article',
            'external' => false,
        ])->values();
    }
    $images = $slides->pluck('img');
    $placeImage = $siteChurch?->image?->url() ?? $images->get(1) ?? $images->first();
    $ctaImage = $images->last() ?? $placeImage;
    $service = $siteChurch ? collect([$siteChurch->main_service_day, $siteChurch->main_service_time])->filter()->implode(' · ') : '';
    $life = [
        ['Actualités', ['Nos', 'actualités'], 'Annonces, temps forts et nouvelles de l’église, du district et de la famille Foursquare.', route('site.news.index'), 'Lire les actualités', $news->first()?->cover?->url(), 'var(--red)', '#fff'],
        ['Événements', ['Notre', 'agenda'], 'Cultes spéciaux, conventions, séminaires : les dates, les lieux et les inscriptions.', route('site.events.index'), 'Voir l’agenda', $events->first()?->cover?->url(), 'var(--blue)', 'var(--sand)'],
        ['Méditations', ['La Parole', 'au quotidien'], 'Une méditation et un verset chaque jour pour nourrir votre marche avec Dieu.', route('site.meditations.index'), 'Lire les méditations', $meditation?->image?->url(), 'var(--gold)', '#fff'],
        ['Découvrir', ['Qui', 'sommes-nous'], 'Histoire, vision et doctrine de l’Église Évangélique Internationale Foursquare.', route('site.discover.index'), 'Découvrir Foursquare', $discover?->image?->url(), 'var(--violet)', 'var(--paper-2)'],
    ];
    $pills = [
        ['Sauveur|Salut|Grâce', 'var(--red)', '9%', '22%', false],
        ['Baptiseur|Saint-Esprit|Puissance', 'var(--blue)', '72%', '17%', false],
        ['Famille|Communion|Partage', null, '4%', '50%', true],
        ['Prière|Louange|Adoration', null, '81%', '47%', true],
        ['Guérisseur|Guérison|Restauration', 'var(--gold)', '13%', '76%', false],
        ['Roi qui revient|Espérance|Éternité', 'var(--violet)', '67%', '79%', false],
    ];
@endphp
@section('content')
    {{-- Hero plein écran : diaporama des bannières --}}
    <section class="hero" data-hero aria-label="À la une">
        <div class="hero-media" aria-hidden="true">
            @forelse ($slides as $slide)
                <figure class="hero-slide @if ($loop->first) is-active @endif" data-slide>
                    <img src="{{ $slide['img'] }}" alt="" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </figure>
            @empty
                <figure class="hero-slide hero-slide--plain is-active" data-slide></figure>
            @endforelse
        </div>
        <div class="hero-shade" aria-hidden="true"></div>

        <div class="wrap hero-content">
            <p class="eyebrow eyebrow--light">Église Foursquare · {{ $where }}</p>
            <h1 class="hero-title" data-split style="--d: 0.15s">
                <span class="line">{{ implode(' ', $words) }}</span>
                @if ($lastWord)<span class="line"><em>{{ $lastWord }}</em></span>@endif
            </h1>
        </div>

        <div class="wrap hero-foot">
            <div class="hero-captions">
                @forelse ($slides as $slide)
                    <div class="hero-caption @if ($loop->first) is-active @endif" data-caption>
                        @if ($slide['title'])<h2>{{ $slide['title'] }}</h2>@endif
                        @if ($slide['text'])<p>{{ $slide['text'] }}</p>@endif
                        @if ($slide['url'])
                            <a class="btn btn-ghost-light" href="{{ $slide['url'] }}" @if ($slide['external']) rel="noopener" target="_blank" @endif>{{ $slide['label'] }} @include('site.partials.arrow')</a>
                        @endif
                    </div>
                @empty
                    <div class="hero-caption is-active">
                        <h2>Bienvenue à la maison</h2>
                        <p>Actualités, événements et méditations de la famille Foursquare.</p>
                        <a class="btn btn-ghost-light" href="{{ route('site.events.index') }}">Voir l’agenda @include('site.partials.arrow')</a>
                    </div>
                @endforelse
            </div>
            @if ($slides->count() > 1)
                <div class="hero-pager">
                    <p class="hero-count" aria-hidden="true"><b data-count-current>01</b> / {{ sprintf('%02d', $slides->count()) }}</p>
                    <div class="hero-dots">
                        @foreach ($slides as $slide)
                            <button class="hero-dot @if ($loop->first) is-active @endif" type="button" data-dot aria-label="Diapositive {{ $loop->iteration }}"><i></i></button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        <a class="scroll-cue" href="#message"><span>Défiler</span><i aria-hidden="true"></i></a>
    </section>

    {{-- Manifeste révélé mot à mot --}}
    <section class="manifesto" id="message">
        <div class="wrap">
            <p class="eyebrow" data-reveal>Notre message</p>
            <p class="manifesto-text" data-scrub>Nous annonçons <em>Jésus-Christ</em>, le Sauveur, celui qui baptise du Saint-Esprit, celui qui guérit et le Roi qui revient. Une famille de foi ouverte à tous, à {{ $siteChurch?->quartier ?: $where }} comme partout en Côte d’Ivoire.</p>
            <div class="manifesto-foot" data-reveal>
                <a class="btn btn-solid" href="{{ route('site.discover.index') }}">Découvrir Foursquare @include('site.partials.arrow')</a>
                <p>L’Église Foursquare tient son nom de l’« Évangile carré » : quatre vérités sur Jésus-Christ au cœur de sa prédication.</p>
            </div>
        </div>
    </section>

    {{-- Chiffres épinglés --}}
    <section class="figures" data-pin="figures" aria-label="Foursquare en chiffres">
        <div class="figures-stage">
            <svg class="figures-lines" viewBox="0 0 1440 900" preserveAspectRatio="none" aria-hidden="true">
                <path class="grey" data-draw pathLength="1" d="M-20 230C260 120 470 370 760 262S1240 70 1460 190"/>
                <path class="grey" data-draw pathLength="1" d="M-20 690C300 520 520 880 820 640S1300 380 1460 520"/>
                <path class="ink" data-draw pathLength="1" d="M-20 770C360 610 640 830 940 610S1320 430 1460 480"/>
            </svg>
            <div class="figures-pills" aria-hidden="true">
                @foreach ($pills as $k => [$list, $color, $x, $y, $filled])
                    <span class="pill @if ($filled) pill--filled @endif" style="--x: {{ $x }}; --y: {{ $y }}; --k: {{ $k }}; @if ($color) --c: {{ $color }}; @endif" data-words="{{ $list }}"><span class="pill-word">{{ explode('|', $list)[0] }}</span></span>
                @endforeach
            </div>
            <div class="figures-states">
                <div class="figure-state is-active">
                    <p class="figure-num" data-count-to="4">4</p>
                    <p class="figure-copy"><em>Un Évangile,</em> quatre vérités</p>
                    <p class="figure-note">Jésus-Christ sauve, baptise du Saint-Esprit, guérit et revient bientôt.</p>
                </div>
                <div class="figure-state">
                    <p class="figure-num">1923</p>
                    <p class="figure-copy">Une Église née à <em>Los Angeles</em></p>
                    <p class="figure-note">Fondée par Aimee Semple McPherson, la famille Foursquare s’est étendue à travers le monde.</p>
                </div>
                <div class="figure-state">
                    <p class="figure-num" data-count-to="{{ $stats['churches'] }}">{{ $stats['churches'] }}</p>
                    <p class="figure-copy">églises en <em>Côte d’Ivoire</em></p>
                    <p class="figure-note">Réparties dans {{ $stats['districts'] }} districts, unies dans une même famille.</p>
                </div>
            </div>
            <div class="figures-ticks" aria-hidden="true"><i class="is-active"></i><i></i><i></i></div>
        </div>
    </section>

    {{-- L'église : titre-image puis visuel --}}
    <section class="place" data-pin="place" aria-labelledby="place-title">
        <div class="place-stage" @if ($placeImage) style="--title-img: url('{{ $placeImage }}')" @endif>
            <h2 class="place-title" id="place-title">
                @if ($siteChurch)<span>Notre</span><span>église</span>@else<span>Nos</span><span>églises</span>@endif
            </h2>
            @if ($placeImage)
                <figure class="place-media"><img src="{{ $placeImage }}" alt="" loading="lazy"></figure>
            @endif
            <div class="place-captions">
                <dl>
                    @if ($siteChurch)
                        <div><dt>Quartier</dt><dd>{{ collect([$siteChurch->quartier, $siteChurch->commune])->filter()->unique()->implode(', ') ?: $siteChurch->city }}</dd></div>
                        @if ($siteChurch->district)<div><dt>District</dt><dd>{{ $siteChurch->district->name }}</dd></div>@endif
                        @if ($service)
                            <div><dt>Culte principal</dt><dd>{{ $service }}</dd></div>
                        @elseif ($siteChurch->pastor_name)
                            <div><dt>Pasteur</dt><dd>{{ $siteChurch->pastor_name }}</dd></div>
                        @else
                            <div><dt>Accueil</dt><dd>Ouvert à tous</dd></div>
                        @endif
                    @else
                        <div><dt>Églises</dt><dd>{{ $stats['churches'] }} assemblées</dd></div>
                        <div><dt>Districts</dt><dd>{{ $stats['districts'] }} districts</dd></div>
                    @endif
                </dl>
                <div class="place-actions">
                    <a class="btn btn-solid" href="{{ $visit }}">{{ $siteChurch ? 'Nous rendre visite' : 'Trouver une église' }} @include('site.partials.arrow')</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Parole du jour --}}
    @if ($verse || $meditation)
        <section class="section word" aria-label="Parole du jour">
            <div class="wrap word-grid">
                @if ($verse)
                    <div>
                        <p class="eyebrow" data-reveal>Verset du jour</p>
                        <blockquote class="word-quote" data-split>« {{ $verse->text }} »</blockquote>
                        <p class="word-ref" data-reveal>{{ $verse->reference }}@if ($verse->bible_version) · {{ $verse->bible_version }}@endif</p>
                    </div>
                @endif
                @if ($meditation)
                    <article class="word-med card" data-reveal>
                        @if ($meditation->image)
                            <figure><img src="{{ $meditation->image->url() }}" alt="" loading="lazy"></figure>
                        @endif
                        <p class="eyebrow">{{ $meditation->isToday() ? 'Méditation du jour' : 'Dernière méditation' }}</p>
                        <h3 class="h3"><a href="{{ route('site.meditations.show', $meditation->id) }}">{{ $meditation->title }}</a></h3>
                        @if ($meditation->scripture_reference)<p class="ref">{{ $meditation->scripture_reference }}</p>@endif
                        <p class="card-text">{{ $meditation->excerpt(220) }}</p>
                        <span class="link">Lire la méditation @include('site.partials.arrow')</span>
                    </article>
                @endif
            </div>
        </section>
    @endif

    {{-- La vie de l'église : cartes empilées --}}
    <section class="life" aria-labelledby="life-title">
        <div class="wrap section-head">
            <div>
                <p class="eyebrow" data-reveal>La vie de l’église</p>
                <h2 class="h2" id="life-title" data-split>Tout ce qui <em>nous rassemble</em></h2>
            </div>
        </div>
        <div class="wrap life-stack" data-pin="stack" style="--n: {{ count($life) }}">
            <div class="life-stage">
                @foreach ($life as $i => [$label, $title, $desc, $url, $cta, $img, $tone, $bg])
                    <article class="life-card @if ($i === 0) is-active @endif" style="--i: {{ $i }}; --tone: {{ $tone }}; --card-bg: {{ $bg }}">
                        <div class="life-text">
                            <p class="life-num">{{ sprintf('%02d', $i + 1) }} — {{ $label }}</p>
                            <div>
                                <h3><span>{{ $title[0] }}</span><em>{{ $title[1] }}</em></h3>
                                <p class="life-desc">{{ $desc }}</p>
                            </div>
                            <div><a class="btn btn-solid" href="{{ $url }}">{{ $cta }} @include('site.partials.arrow')</a></div>
                        </div>
                        @if ($img)
                            <figure class="life-media"><img src="{{ $img }}" alt="" loading="lazy"></figure>
                        @else
                            <figure class="life-media life-media--plain" aria-hidden="true"><span>{{ mb_substr($label, 0, 1) }}</span></figure>
                        @endif
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Agenda --}}
    <section class="section agenda" aria-labelledby="agenda-title">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <p class="eyebrow" data-reveal>Agenda</p>
                    <h2 class="h2" id="agenda-title" data-split>Prochains <em>événements</em></h2>
                </div>
                <a class="link" href="{{ route('site.events.index') }}" data-reveal>Tout l’agenda @include('site.partials.arrow')</a>
            </div>
            @if ($events->isEmpty())
                @include('site.partials.empty', ['text' => 'Aucun événement à venir pour le moment.'])
            @else
                <ol class="agenda-list" data-preview data-stagger>
                    @foreach ($events as $item)
                        @php($start = SiteFormat::local($item->start_at))
                        <li>
                            <a class="agenda-row" href="{{ route('site.events.show', $item->slug) }}" @if ($item->cover) data-img="{{ $item->cover->url() }}" @endif>
                                <time class="agenda-date" datetime="{{ $item->start_at->toIso8601String() }}"><span class="d">{{ $start->format('d') }}</span><span class="m">{{ $start->translatedFormat('M Y') }}</span></time>
                                <span class="agenda-title">{{ $item->title }}</span>
                                <span class="agenda-place">{{ collect([$start->translatedFormat('l').' à '.$start->format('G').' h '.$start->format('i'), $item->venue_name ?: $item->commune])->filter()->implode(' · ') }}</span>
                                <span class="agenda-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></span>
                            </a>
                        </li>
                    @endforeach
                </ol>
                <figure class="agenda-preview" aria-hidden="true"><div><img alt=""></div></figure>
            @endif
        </div>
    </section>

    {{-- Actualités en carrousel --}}
    <section class="section news" data-carousel aria-labelledby="news-title">
        <div class="wrap section-head">
            <div>
                <p class="eyebrow" data-reveal>Actualités</p>
                <h2 class="h2" id="news-title" data-split>Notre <em>actualité</em></h2>
            </div>
            <div class="section-tools" data-reveal>
                @if ($news->count() > 1)
                    <button class="icon-btn" type="button" data-prev aria-label="Actualités précédentes"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M20 12H5m5-5-5 5 5 5"/></svg></button>
                    <button class="icon-btn" type="button" data-next aria-label="Actualités suivantes"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></button>
                @endif
                <a class="link" href="{{ route('site.news.index') }}">Toutes les actualités @include('site.partials.arrow')</a>
            </div>
        </div>
        @if ($news->isEmpty())
            <div class="wrap">@include('site.partials.empty', ['text' => 'Aucune actualité pour le moment.'])</div>
        @else
            <div class="news-track" data-track data-stagger>
                @foreach ($news as $item)
                    <div class="news-card">@include('site.partials.news-card')</div>
                @endforeach
            </div>
            <div class="wrap"><div class="news-progress" aria-hidden="true"><i data-progress></i></div></div>
        @endif
    </section>

    {{-- Appel final --}}
    <section class="cta" aria-labelledby="cta-title">
        @if ($ctaImage)
            <figure class="cta-media" aria-hidden="true"><img src="{{ $ctaImage }}" alt="" loading="lazy" data-parallax="0.12"></figure>
        @endif
        <div class="wrap cta-in">
            <p class="eyebrow eyebrow--light" data-reveal>Venez comme vous êtes</p>
            <h2 class="h2" id="cta-title" data-split>Il y a une <em>place</em> pour vous</h2>
            <div class="cta-actions" data-reveal>
                <a class="btn btn-light" href="{{ $visit }}">Nous rendre visite @include('site.partials.arrow')</a>
                @if ($store = config('site.play_store_url'))<a class="btn btn-ghost-light" href="{{ $store }}" rel="noopener" target="_blank">Télécharger l’app</a>@endif
                @foreach (array_filter(['Facebook' => $social['facebook_url'] ?? null, 'YouTube' => $social['youtube_url'] ?? null, 'TikTok' => $social['tiktok_url'] ?? null]) as $label => $url)
                    <a class="btn btn-ghost-light" href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </section>
@endsection
