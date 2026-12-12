<article class="card">
    <figure class="card-media @unless ($item->cover) card-media--plain @endunless">
        @if ($item->cover)
            <img src="{{ $item->cover->url() }}" alt="" loading="lazy">
        @else
            <span aria-hidden="true">{{ mb_substr($item->title, 0, 1) }}</span>
        @endif
    </figure>
    @include('site.partials.badge', ['item' => $item])
    <h3><a href="{{ route('site.news.show', $item->slug) }}">{{ $item->title }}</a></h3>
    @if ($item->excerpt)<p class="card-text">{{ $item->excerpt }}</p>@endif
    @if ($item->published_at)<p class="card-meta">{{ \App\Support\SiteFormat::date($item->published_at) }}</p>@endif
</article>
