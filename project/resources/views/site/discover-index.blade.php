@extends('site.layout')
@section('title', 'Découvrir Foursquare')
@section('description', 'Histoire, vision, doctrine et organisation de l’Église Foursquare Côte d’Ivoire.')
@section('content')
    @include('site.partials.page-hero', [
        'title' => 'Découvrir',
        'accent' => 'Foursquare',
        'current' => 'Découvrir',
        'lead' => 'Histoire, vision, doctrine et organisation de l’Église Évangélique Internationale Foursquare Côte d’Ivoire.',
    ])
    <div class="wrap page-body">
        @if ($items->isEmpty())
            @include('site.partials.empty', ['text' => 'Contenu à venir.'])
        @else
            <div class="cards" data-stagger>
                @foreach ($items as $item)
                    <article class="card">
                        <figure class="card-media @unless ($item->image) card-media--plain @endunless">
                            @if ($item->image)
                                <img src="{{ $item->image->url() }}" alt="" loading="lazy">
                            @else
                                <span aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                            @endif
                        </figure>
                        <p class="badge">{{ sprintf('%02d', $loop->iteration) }}</p>
                        <h3><a href="{{ route('site.discover.show', $item->key) }}">{{ $item->title }}</a></h3>
                        <p class="card-text">{{ \Illuminate\Support\Str::limit(trim(strip_tags(str_replace('<', ' <', (string) $item->content))), 140) }}</p>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
