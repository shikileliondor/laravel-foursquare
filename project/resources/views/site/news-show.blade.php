@extends('site.layout')
@section('title', $item->title)
@section('description', \Illuminate\Support\Str::limit($item->excerpt ?: strip_tags((string) $item->content), 160))
@if ($item->cover)
    @section('og_image', $item->cover->url())
@endif
@section('content')
    <article>
        <header class="page-hero">
            <div class="wrap">
                <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
                    <a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><a href="{{ route('site.news.index') }}">Actualités</a>
                </nav>
                <div data-reveal>@include('site.partials.badge', ['item' => $item])</div>
                <h1 class="h1 h1--post" data-split>{{ $item->title }}</h1>
                @if ($item->published_at)<p class="page-hero-meta" data-reveal>{{ \App\Support\SiteFormat::date($item->published_at) }}</p>@endif
            </div>
        </header>
        @if ($item->cover)
            <figure class="post-cover" data-reveal="clip"><img src="{{ $item->cover->url() }}" alt=""></figure>
        @endif
        <div class="wrap page-body">
            <div class="post-grid post-grid--solo">
                <div>
                    @if ($item->excerpt)<p class="lead post-lead" data-reveal>{{ $item->excerpt }}</p>@endif
                    <div class="prose" data-reveal>{!! \App\Support\SiteFormat::html($item->content) !!}</div>
                    @include('site.partials.share', ['title' => $item->title])
                    @include('site.partials.back', ['href' => route('site.news.index'), 'label' => 'Toutes les actualités'])
                </div>
            </div>
        </div>
    </article>
@endsection
