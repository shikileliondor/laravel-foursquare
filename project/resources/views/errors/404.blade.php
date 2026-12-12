@extends('site.layout')
@section('title', 'Page introuvable')
@section('content')
    <section class="page-hero">
        <div class="wrap">
            <p class="error-code" aria-hidden="true" data-reveal>404</p>
            <h1 class="h1" data-split>Page <em>introuvable</em></h1>
            <p class="lead" data-reveal>Cette page n’existe pas ou n’est plus publiée.</p>
            <p class="actions" style="margin-top: 36px" data-reveal><a class="btn btn-solid" href="{{ route('home') }}">Retour à l’accueil @include('site.partials.arrow')</a></p>
        </div>
    </section>
@endsection
