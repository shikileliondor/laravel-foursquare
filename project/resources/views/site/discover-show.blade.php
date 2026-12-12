@extends('site.layout')
@section('title', $item->title)
@section('description', \Illuminate\Support\Str::limit(trim(strip_tags(str_replace('<', ' <', (string) $item->content))), 160))
@section('content')
    <article>
        <header class="page-hero">
            <div class="wrap">
                <nav class="crumbs" aria-label="Fil d’Ariane" data-reveal>
                    <a href="{{ route('home') }}">Accueil</a><span aria-hidden="true">/</span><a href="{{ route('site.discover.index') }}">Découvrir</a>
                </nav>
                <h1 class="h1 h1--post" data-split>{{ $item->title }}</h1>
            </div>
        </header>
        @if ($item->image)
            <figure class="post-cover" data-reveal="clip"><img src="{{ $item->image->url() }}" alt=""></figure>
        @endif
        <div class="wrap page-body">
            <div class="post-grid post-grid--solo">
                <div>
                    @if (filled($item->content))
                        <div class="prose" data-reveal>{!! \App\Support\SiteFormat::html($item->content) !!}</div>
                    @else
                        @include('site.partials.empty', ['text' => 'Contenu à venir.'])
                    @endif
                    @if ($items->count() > 1)
                        <nav class="pills" aria-label="Autres rubriques" style="margin: 60px 0 0">
                            @foreach ($items as $other)
                                <a href="{{ route('site.discover.show', $other->key) }}" @if ($other->key === $item->key) aria-current="page" @endif>{{ $other->title }}</a>
                            @endforeach
                        </nav>
                    @endif
                </div>
            </div>
        </div>
    </article>
@endsection
