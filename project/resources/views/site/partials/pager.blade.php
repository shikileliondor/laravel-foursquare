@if ($items->hasPages())
    <nav class="pager" aria-label="Pages">
        @if ($items->previousPageUrl())<a class="btn" href="{{ $items->previousPageUrl() }}">Précédent</a>@else<span></span>@endif
        <span>Page {{ $items->currentPage() }} sur {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a class="btn btn-solid" href="{{ $items->nextPageUrl() }}">Suivant @include('site.partials.arrow')</a>@else<span></span>@endif
    </nav>
@endif
