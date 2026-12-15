@extends('site.layout')
@section('title', $title)
@section('description', $lead)
@section('content')
    @include('site.partials.page-hero', ['title' => $title, 'accent' => '', 'current' => $title, 'lead' => $lead])
    <div class="wrap page-body">
        @if (($page ?? '') === 'faith' && isset($verse) && $verse)
            <section class="portal-highlight"><p class="rev-category">Verset du jour</p><blockquote>« {{ $verse->text }} »</blockquote><strong>{{ $verse->reference }}</strong></section>
        @endif

        @if (isset($items) && $items->isNotEmpty())
            <div class="cards @if ($page === 'dossiers') portal-series @endif">
                @foreach ($items as $item)
                    @if ($page === 'dossiers')
                        <article class="portal-series-card">
                            <a href="{{ route('site.articles.show', $item->slug) }}">
                                @if ($item->cover)<img src="{{ $item->cover->url() }}" alt="" loading="lazy">@endif
                                <div><p class="rev-category">Dossier</p><h2>{{ $item->title }}</h2></div>
                            </a>
                        </article>
                    @elseif ($page === 'media')
                        @include('site.partials.news-card')
                    @elseif ($page === 'faith')
                        <article class="card">
                            @if ($item->image)<figure class="card-media"><img src="{{ $item->image->thumbUrl() }}" alt="" loading="lazy"></figure>@endif
                            <p class="rev-category">Méditation</p><h2><a href="{{ route('site.meditations.show', $item->id) }}">{{ $item->title }}</a></h2><p>{{ $item->excerpt(130) }}</p>
                        </article>
                    @elseif ($page === 'departments')
                        <article class="card">
                            @if ($item->image)<figure class="card-media"><img src="{{ $item->image->thumbUrl() }}" alt="" loading="lazy"></figure>@endif
                            <p class="rev-category">Vie de l’église</p><h2>{{ $item->title }}</h2>@if ($item->content)<p>{{ str(strip_tags($item->content))->limit(150) }}</p>@endif
                        </article>
                    @elseif ($page === 'pastoral')
                        <article class="card portal-person">
                            @if ($item->photo)<figure class="card-media"><img src="{{ $item->photo->thumbUrl() }}" alt="Portrait de {{ $item->name }}" loading="lazy"></figure>@endif
                            <p class="rev-category">{{ $item->position }}</p><h2>{{ $item->name }}</h2>@if ($item->description)<p>{{ $item->description }}</p>@endif
                        </article>
                    @endif
                @endforeach
            </div>
        @elseif (($page ?? '') === 'join' && $siteChurch)
            <section class="portal-info"><h2>Bienvenue à Niangon Révélation</h2><p>{{ $siteChurch->description }}</p><dl><div><dt>Culte</dt><dd>{{ $siteChurch->main_service_day }} · {{ $siteChurch->main_service_time }}</dd></div><div><dt>Adresse</dt><dd>{{ collect([$siteChurch->address, $siteChurch->quartier, $siteChurch->commune])->filter()->implode(', ') }}</dd></div></dl><a class="rev-solid-button" href="{{ route('site.contact') }}">Nous contacter</a></section>
        @elseif (($page ?? '') === 'application')
            <section class="portal-info"><h2>RevConnect sur votre téléphone</h2><p>Recevez les informations de l’église et accédez aux contenus où que vous soyez.</p>@if (config('site.play_store_url'))<a class="rev-solid-button" href="{{ config('site.play_store_url') }}">Télécharger sur Android</a>@endif @if (config('site.app_store_url'))<a class="rev-outline-button" href="{{ config('site.app_store_url') }}">Télécharger sur iPhone</a>@endif</section>
        @elseif (($page ?? '') === 'contact' && $siteChurch)
            <section class="portal-info"><h2>Nous contacter</h2><p>{{ collect([$siteChurch->address, $siteChurch->quartier, $siteChurch->commune])->filter()->implode(', ') }}</p>@if ($siteChurch->official_email)<p><a href="mailto:{{ $siteChurch->official_email }}">{{ $siteChurch->official_email }}</a></p>@endif @if ($siteChurch->secretariat_phone)<p><a href="tel:{{ preg_replace('/\s+/', '', $siteChurch->secretariat_phone) }}">{{ $siteChurch->secretariat_phone }}</a></p>@endif</section>
        @else
            @include('site.partials.empty', ['text' => 'Aucun contenu disponible pour le moment.'])
        @endif
    </div>
@endsection
