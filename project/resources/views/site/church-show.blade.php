@extends('site.layout')
@section('title', $church->name)
@section('description', \Illuminate\Support\Str::limit(collect([$church->name, $church->district?->name, $church->commune, strip_tags((string) $church->description)])->filter()->implode(' · '), 160))
@if ($church->image)
    @section('og_image', $church->image->url())
@endif
@php
    $map = \App\Support\SiteFormat::mapUrl($church);
    $tel = \App\Support\SiteFormat::tel($church->secretariat_phone);
    $wa = \App\Support\SiteFormat::whatsapp($church->official_whatsapp);
    $address = collect([$church->address, $church->quartier, $church->commune, $church->city])->filter()->unique()->implode(', ');
    $service = collect([$church->main_service_day, $church->main_service_time])->filter()->implode(' · ');
    $social = array_filter([
        'Facebook' => $church->facebook_url, 'YouTube' => $church->youtube_url,
        'Instagram' => $church->instagram_url, 'TikTok' => $church->tiktok_url, 'Site web' => $church->website_url,
    ]);
@endphp
@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Church',
        'name' => $church->name,
        'address' => $address ?: null,
        'telephone' => $church->secretariat_phone,
        'email' => $church->official_email,
        'image' => $church->image?->url(),
        'geo' => $church->latitude && $church->longitude ? ['@type' => 'GeoCoordinates', 'latitude' => $church->latitude, 'longitude' => $church->longitude] : null,
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
    @php
        $pastors = array_filter([
            $church->pastor_name ? ['Pasteur principal', $church->pastor_name, $church->pastorPhoto?->url()] : null,
            $church->assistant_pastor_name ? ['Pasteur assistant', $church->assistant_pastor_name, $church->assistantPastorPhoto?->url()] : null,
        ]);
    @endphp
    <article>
        <header class="page-hero">
            <div class="wrap">
                <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
                    <a href="{{ route('home') }}">Accueil</a>
                    @unless (request()->routeIs('site.church'))<span aria-hidden="true">/</span><a href="{{ route('site.churches.index') }}">Églises</a>@endunless
                </nav>
                @if ($church->district)<p class="badge badge-district" data-reveal>{{ $church->district->name }}</p>@endif
                <h1 class="h1 h1--post" data-split>{{ $church->name }}</h1>
                @if ($address)<p class="page-hero-meta" data-reveal>{{ $address }}</p>@endif
            </div>
        </header>
        @if ($church->image)
            <figure class="post-cover" data-reveal="clip"><img src="{{ $church->image->url() }}" alt=""></figure>
        @endif
        <div class="wrap page-body">
            <div class="post-grid">
                <div>
                    @if ($pastors)
                        <section class="team" aria-label="Pasteurs" data-stagger>
                            @foreach ($pastors as [$role, $name, $photo])
                                <div class="person">
                                    @if ($photo)
                                        <span class="person-photo"><img src="{{ $photo }}" alt="" loading="lazy"></span>
                                    @else
                                        <span class="person-photo person-photo--plain" aria-hidden="true">{{ mb_substr($name, 0, 1) }}</span>
                                    @endif
                                    <span><small>{{ $role }}</small><strong>{{ $name }}</strong></span>
                                </div>
                            @endforeach
                        </section>
                    @endif
                    @if ($church->description)
                        <div class="prose" data-reveal @if ($pastors) style="margin-top: 48px" @endif>{!! nl2br(e($church->description)) !!}</div>
                    @elseif (! $pastors)
                        <p class="lead" data-reveal>Retrouvez ci-contre l’adresse, les horaires et les contacts de l’église.</p>
                    @endif
                    @include('site.partials.share', ['title' => $church->name])
                </div>
                <aside class="post-aside" data-reveal>
                    <dl class="facts">
                        @if ($address)<div><dt>Adresse</dt><dd>{{ $address }}</dd></div>@endif
                        @if ($service)<div><dt>Culte principal</dt><dd>{{ $service }}</dd></div>@endif
                        @if ($church->service_times)<div><dt>Horaires</dt><dd class="pre">{{ $church->service_times }}</dd></div>@endif
                        @if ($church->secretariat_phone)<div><dt>Secrétariat</dt><dd>{{ $church->secretariat_phone }}</dd></div>@endif
                        @if ($church->official_email)<div><dt>E-mail</dt><dd><a href="mailto:{{ $church->official_email }}">{{ $church->official_email }}</a></dd></div>@endif
                        @if ($church->district)<div><dt>District</dt><dd>{{ $church->district->name }}</dd></div>@endif
                    </dl>
                    @if ($map || $tel || $wa)
                        <p class="actions">
                            @if ($map)<a class="btn btn-solid" href="{{ $map }}" rel="noopener" target="_blank">Voir sur la carte</a>@endif
                            @if ($tel)<a class="btn" href="{{ $tel }}">Appeler</a>@endif
                            @if ($wa)<a class="btn" href="{{ $wa }}" rel="noopener" target="_blank">WhatsApp</a>@endif
                        </p>
                    @endif
                    @if ($social)
                        <p class="actions">@foreach ($social as $label => $url)<a class="btn" href="{{ $url }}" rel="noopener" target="_blank">{{ $label }}</a>@endforeach</p>
                    @endif
                </aside>
            </div>
        </div>
    </article>

    @if ($events->isNotEmpty())
        <section class="related">
            <div class="wrap">
                <div class="section-head">
                    <div><p class="eyebrow" data-reveal>Agenda</p><h2 class="h2" data-split>Prochains <em>événements</em></h2></div>
                </div>
                <div class="cards" data-stagger>@foreach ($events as $item) @include('site.partials.event-card') @endforeach</div>
            </div>
        </section>
    @endif
    @if ($news->isNotEmpty())
        <section class="related">
            <div class="wrap">
                <div class="section-head">
                    <div><p class="eyebrow" data-reveal>Actualités</p><h2 class="h2" data-split>La vie de <em>l’église</em></h2></div>
                </div>
                <div class="cards" data-stagger>@foreach ($news as $item) @include('site.partials.news-card') @endforeach</div>
            </div>
        </section>
    @endif
@endsection
