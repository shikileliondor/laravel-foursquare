@extends('site.layout')
@section('title', 'Méditations')
@section('content')
    @include('site.partials.page-hero', [
        'title' => 'La Parole',
        'accent' => 'au quotidien',
        'current' => 'Méditations',
        'lead' => 'Une méditation chaque jour pour nourrir votre marche avec Dieu.',
    ])
    <div class="wrap page-body">
        @if ($items->isEmpty())
            @include('site.partials.empty', ['text' => 'Aucune méditation publiée pour le moment.'])
        @else
            <div class="cards" data-stagger>
                @foreach ($items as $item)
                    <article class="card card--panel">
                        <p class="badge">{{ \App\Support\SiteFormat::date($item->publication_date) }}</p>
                        <h3><a href="{{ route('site.meditations.show', $item->id) }}">{{ $item->title }}</a></h3>
                        @if ($item->scripture_reference)<p class="ref">{{ $item->scripture_reference }}</p>@endif
                        <p class="card-text">{{ $item->excerpt(180) }}</p>
                        <p class="card-foot"><span>Lire la méditation</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></p>
                    </article>
                @endforeach
            </div>
            @include('site.partials.pager')
        @endif
    </div>
@endsection
