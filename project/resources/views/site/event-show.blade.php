@extends('site.layout')
@section('title', $item->title)
@section('description', \Illuminate\Support\Str::limit(\App\Support\SiteFormat::eventWhen($item).' · '.strip_tags((string) $item->description), 160))
@if ($item->cover)
    @section('og_image', $item->cover->url())
@endif
@php
    $map = \App\Support\SiteFormat::mapUrl($item);
    $tel = \App\Support\SiteFormat::tel($item->contact_phone);
    $wa = \App\Support\SiteFormat::whatsapp($item->official_whatsapp);
    $place = collect([$item->venue_name, $item->address, $item->commune])->filter()->implode(', ');
@endphp
@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $item->title,
        'startDate' => $item->start_at?->toIso8601String(),
        'endDate' => $item->end_at?->toIso8601String(),
        'eventStatus' => $item->status === 'CANCELLED' ? 'https://schema.org/EventCancelled' : 'https://schema.org/EventScheduled',
        'location' => $place ? ['@type' => 'Place', 'name' => $item->venue_name ?: $place, 'address' => $place] : null,
        'image' => $item->cover?->url(),
        'organizer' => $item->organizer_name ? ['@type' => 'Organization', 'name' => $item->organizer_name] : null,
    ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
    <article>
        <header class="page-hero">
            <div class="wrap">
                <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
                    <a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><a href="{{ route('site.events.index') }}">Événements</a>
                </nav>
                <div data-reveal>@include('site.partials.badge', ['item' => $item])</div>
                <h1 class="h1 h1--post" data-split>{{ $item->title }}</h1>
                <p class="page-hero-meta" data-reveal>{{ \App\Support\SiteFormat::eventWhen($item) }}@if ($item->status === 'CANCELLED') · <strong>Annulé</strong>@endif</p>
            </div>
        </header>
        @if ($item->cover)
            <figure class="post-cover" data-reveal="clip"><img src="{{ $item->cover->url() }}" alt=""></figure>
        @endif
        <div class="wrap page-body">
            <div class="post-grid">
                <div>
                    @if ($item->description)
                        <div class="prose" data-reveal>{!! \App\Support\SiteFormat::html($item->description) !!}</div>
                    @else
                        <p class="lead" data-reveal>Toutes les informations pratiques sont réunies ci-contre.</p>
                    @endif
                    @include('site.partials.share', ['title' => $item->title])
                    @include('site.partials.back', ['href' => route('site.events.index'), 'label' => 'Tout l’agenda'])
                </div>
                <aside class="post-aside" data-reveal>
                    <dl class="facts">
                        <div><dt>Quand</dt><dd>{{ \App\Support\SiteFormat::eventWhen($item) }}</dd></div>
                        @if ($place)<div><dt>Où</dt><dd>{{ $place }}</dd></div>@endif
                        @if ($item->organizer_name)<div><dt>Organisé par</dt><dd>{{ $item->organizer_name }}</dd></div>@endif
                        @if ($item->contact_phone)<div><dt>Contact</dt><dd>{{ $item->contact_phone }}</dd></div>@endif
                    </dl>
                    @if ($map || $tel || $wa)
                        <p class="actions">
                            @if ($map)<a class="btn btn-solid" href="{{ $map }}" rel="noopener" target="_blank">Voir sur la carte</a>@endif
                            @if ($tel)<a class="btn" href="{{ $tel }}">Appeler</a>@endif
                            @if ($wa)<a class="btn" href="{{ $wa }}" rel="noopener" target="_blank">WhatsApp</a>@endif
                        </p>
                    @endif
                </aside>
            </div>
        </div>
    </article>
@endsection
