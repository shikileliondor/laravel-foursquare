<article class="card">
    <figure class="card-media @unless ($item->cover) card-media--plain @endunless">
        @if ($item->cover)
            <img src="{{ $item->cover->url() }}" alt="" loading="lazy">
        @else
            <span aria-hidden="true">{{ \App\Support\SiteFormat::local($item->start_at)->format('d') }}</span>
        @endif
    </figure>
    @include('site.partials.badge', ['item' => $item])
    <h3><a href="{{ route('site.events.show', $item->slug) }}">{{ $item->title }}</a></h3>
    <p class="card-meta">{{ \App\Support\SiteFormat::eventWhen($item) }}</p>
    @if ($item->venue_name || $item->commune)<p class="card-meta">{{ collect([$item->venue_name, $item->commune])->filter()->implode(' · ') }}</p>@endif
</article>
