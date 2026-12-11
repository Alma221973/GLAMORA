@extends('layouts.public')

@section('content')
    <section class="hero container" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow"><span aria-hidden="true"></span> Salón de belleza</p>
            <h1 id="hero-title">Realza<br> <em>tu belleza.</em></h1>
            <p class="hero-summary">Un espacio para hacer una pausa, cuidarte y encontrar un estilo que se sienta tuyo.</p>
            <a class="button button-primary" href="#experiencia">Conoce GLAMORA <span aria-hidden="true">→</span></a>
        </div>
        <figure class="reception">
            <img src="{{ asset('recepcion.jpg') }}" width="1536" height="1024" alt="Recepción conceptual con paneles de madera, mostrador de mármol, flores rosadas y el letrero luminoso GLAMORA — Salón de Belleza coronado por tres hojas." fetchpriority="high">
            <figcaption>Ilustración conceptual de la recepción</figcaption>
        </figure>
    </section>

    <section class="experience" id="experiencia" aria-labelledby="experience-title">
        <div class="container">
            <p class="eyebrow">La experiencia GLAMORA</p>
            <h2 id="experience-title">Tu momento de cuidado</h2>
            <div class="experience-grid">
                <article class="card card-tinted">
                    <span class="accent accent-lavender" aria-hidden="true"></span>
                    <h3>Estilo personal</h3>
                    <p>Ideas de belleza que acompañan tu personalidad y tu día a día.</p>
                </article>
                <article class="card">
                    <span class="accent accent-nude" aria-hidden="true"></span>
                    <h3>Un espacio acogedor</h3>
                    <p>Luz cálida, madera y flores para disfrutar de una pausa.</p>
                </article>
                <article class="card">
                    <span class="accent accent-olive" aria-hidden="true"></span>
                    <h3>Cuidado en los detalles</h3>
                    <p>Una experiencia pensada para que te sientas a gusto desde que llegas.</p>
                </article>
            </div>
        </div>
    </section>
@endsection
