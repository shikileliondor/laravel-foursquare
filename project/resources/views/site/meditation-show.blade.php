@extends('site.layout')
@section('title', $item->title)
@section('description', $item->excerpt(160))
@if ($item->image)
    @section('og_image', $item->image->url())
@endif
@section('content')
    <article>
        <header class="page-hero">
            <div class="wrap">
                <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
                    <a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><a href="{{ route('site.meditations.index') }}">Méditations</a>
                </nav>
                <p class="badge" data-reveal>{{ \App\Support\SiteFormat::date($item->publication_date) }}</p>
                <h1 class="h1 h1--post" data-split>{{ $item->title }}</h1>
                @if ($item->scripture_reference)<p class="page-hero-meta ref" data-reveal>{{ $item->scripture_reference }}</p>@endif
            </div>
        </header>
        @if ($item->image)
            <figure class="post-cover" data-reveal="clip"><img src="{{ $item->image->url() }}" alt=""></figure>
        @endif
        <div class="wrap page-body">
            <div class="post-grid post-grid--solo">
                <div>
                    <div class="prose" data-reveal>{!! \App\Support\SiteFormat::html($item->content) !!}</div>
                    @if ($item->author)<p class="ref" style="margin-top: 32px">— {{ $item->author }}</p>@endif
                    @include('site.partials.share', ['title' => $item->title])
                    @include('site.partials.back', ['href' => route('site.meditations.index'), 'label' => 'Toutes les méditations'])
                </div>
            </div>
        </div>
    </article>
@endsection
