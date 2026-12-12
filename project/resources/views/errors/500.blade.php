@extends('site.layout')
@section('title', 'Connexion impossible')
@section('content')
    <section class="page-hero">
        <div class="wrap">
            <p class="error-code" aria-hidden="true" data-reveal>500</p>
            <h1 class="h1" data-split>Connexion <em>impossible</em></h1>
            <p class="lead" data-reveal>Le site ne parvient pas à charger son contenu pour le moment.</p>
            <p class="actions" style="margin-top: 36px" data-reveal><a class="btn btn-solid" href="{{ url()->current() }}">Réessayer</a></p>
        </div>
    </section>
@endsection
