@extends('site.layout')
@section('title', 'Annuaire des églises')
@section('content')
    @include('site.partials.page-hero', [
        'title' => 'Annuaire des',
        'accent' => 'églises',
        'current' => 'Églises',
        'lead' => 'Trouvez une église Foursquare près de chez vous, partout en Côte d’Ivoire.',
    ])
    <div class="wrap page-body">
        <form class="filters" method="get" action="{{ route('site.churches.index') }}" role="search" data-reveal>
            <label>Rechercher<input type="search" name="q" value="{{ $q }}" placeholder="Nom, commune, quartier…"></label>
            <label>District
                <select name="district">
                    <option value="">Tous les districts</option>
                    @foreach ($districts as $d)<option value="{{ $d->id }}" @selected($district === $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </label>
            <button class="btn btn-solid" type="submit">Filtrer @include('site.partials.arrow')</button>
        </form>
        @if ($items->isEmpty())
            @include('site.partials.empty', ['text' => 'Aucune église ne correspond à votre recherche.'])
        @else
            <div class="cards" data-stagger>
                @foreach ($items as $church)
                    @php($where = collect([$church->quartier, $church->commune])->filter()->unique()->implode(' · '))
                    <article class="card card--panel">
                        @if ($church->district)<p class="badge badge-district">{{ $church->district->name }}</p>@endif
                        <h3><a href="{{ route('site.churches.show', $church->slug) }}">{{ $church->name }}</a></h3>
                        @if ($where)<p class="card-meta">{{ $where }}</p>@endif
                        <p class="card-foot">
                            <span>@if ($church->main_service_day || $church->main_service_time)Culte : {{ collect([$church->main_service_day, $church->main_service_time])->filter()->implode(' · ') }}@else Voir la fiche @endif</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="M4 12h15m-5-5 5 5-5 5"/></svg>
                        </p>
                    </article>
                @endforeach
            </div>
            @include('site.partials.pager')
        @endif
    </div>
@endsection
