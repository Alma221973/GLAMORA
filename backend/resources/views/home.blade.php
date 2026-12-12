@extends('layouts.public')

@section('content')
    <section class="hero container" aria-labelledby="hero-title">
        <div class="hero-copy">
            <p class="eyebrow"><span aria-hidden="true"></span> Salón de belleza</p>
            <h1 id="hero-title">Realza<br><em>tu belleza.</em></h1>
            <p class="hero-summary">Cuidado capilar, uñas y faciales. Explora los servicios, consulta precios y elige cómo quieres cuidarte.</p>
            <div class="hero-acciones">
                <a class="button button-primary" href="{{ route('cotizador') }}">Armar mi cotización <span aria-hidden="true">→</span></a>
                <a class="button button-outline" href="#experiencia">Conoce GLAMORA</a>
            </div>
        </div>
        <figure class="reception">
            <img src="{{ asset('recepcion.jpg') }}" width="1536" height="1024" alt="Recepción conceptual de GLAMORA con madera cálida, mármol y flores." fetchpriority="high">
            <figcaption>Ilustración conceptual de la recepción</figcaption>
        </figure>
    </section>

    <section class="experience" id="experiencia" aria-labelledby="experience-title">
        <div class="container">
            <div class="section-heading"><h2 id="experience-title">Elige tu próximo cuidado</h2>
                <a class="link-accion" href="{{ route('servicios.catalogo') }}">Ver todos los servicios <span aria-hidden="true">→</span></a></div>
            <div class="experience-grid">
                @foreach ([
                    ['Cabello', 'Cortes, color y tratamientos capilares.', 'balayage-premium.jpg'],
                    ['Uñas', 'Manicuras, pedicuras y acabados para cada ocasión.', 'manicura-semipermanente.jpg'],
                    ['Facial', 'Limpieza e hidratación según lo que busca tu piel.', 'hidratacion-facial.jpg'],
                ] as [$categoria, $descripcion, $imagen])
                    <article class="card home-servicio">
                        <img src="{{ asset('editorial/'.$imagen) }}" alt="" width="600" height="600" loading="lazy" decoding="async">
                        <div><h3>{{ $categoria }}</h3><p>{{ $descripcion }}</p>
                        <a href="{{ route('servicios.catalogo', ['categoria'=>$categoria]) }}" class="link-accion">Explorar {{ mb_strtolower($categoria) }} <span aria-hidden="true">→</span></a></div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endsection
