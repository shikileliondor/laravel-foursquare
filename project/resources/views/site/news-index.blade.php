@extends('site.layout')
@section('title', 'Actualités')
@section('content')
    @include('site.partials.page-hero', [
        'title' => 'Nos',
        'accent' => 'actualités',
        'current' => 'Actualités',
        'lead' => 'Annonces, temps forts et nouvelles de l’église, du district et de la famille Foursquare.',
    ])
    <div class="wrap page-body">
        <form class="filters" method="get" action="{{ route('site.news.index') }}" role="search">
            @if ($scope)<input type="hidden" name="portee" value="{{ $scope }}">@endif
            <label>Rechercher<input type="search" name="q" value="{{ $q }}" placeholder="Titre, sujet, mot-clé…"></label>
            <button class="btn btn-solid" type="submit">Rechercher</button>
        </form>
        <nav class="pills" aria-label="Filtrer par portée" data-reveal>
            @foreach (['' => 'Toutes', 'NATIONAL' => 'National', 'DISTRICT' => 'District', 'CHURCH' => 'Mon église'] as $key => $label)
                <a href="{{ route('site.news.index', array_filter(['portee' => $key ?: null, 'q' => $q ?: null])) }}" @if (($scope ?? '') === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @if ($items->isEmpty())
            @include('site.partials.empty', ['text' => 'Aucune actualité pour le moment.'])
        @else
            <div class="cards" data-stagger>@foreach ($items as $item) @include('site.partials.news-card') @endforeach</div>
            @include('site.partials.pager')
        @endif
    </div>
@endsection
