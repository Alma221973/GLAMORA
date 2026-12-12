@extends('layouts.public')
@section('title', 'Servicios · GLAMORA')
@section('content')
    <div class="container clientes-pagina empleados-pagina servicios-pagina">
        <header class="clientes-cabecera">
            <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
            <div>
                <h1>Servicios</h1>
                <p>Encuentra el cuidado que buscas y consulta su precio y duración.</p>
                <span class="clientes-conteo">{{ $servicios->total() }} {{ $servicios->total() === 1 ? 'servicio' : 'servicios' }}</span>
            </div>
            <div class="clientes-acciones">
                <a class="button button-outline" href="{{ route('cotizador') }}">Cotizar servicios</a>
            @can('reservar-en-linea')
                @if (config('reservaciones.horario_salon'))
                    <a class="button button-primary" href="{{ route('reservaciones.online') }}">Reservar cita</a>
                @endif
            @endcan
            </div>
        </header>
        @include('servicios.filtros')
        @component('servicios.resultados', compact('servicios', 'papelera'))
            <ul class="servicios-catalogo" role="list">
                @foreach ($servicios as $servicio)
                    <li class="card servicio-tarjeta">
                        @include('servicios.imagen')
                        <div class="servicio-tarjeta-contenido">
                            <p class="clientes-ceja">{{ $servicio->categoria }}</p>
                            <h2>{{ $servicio->nombre }}</h2>
                            @if ($servicio->valoraciones_publicadas_count)
                                <p class="fidelidad-calificacion"><span aria-hidden="true">★</span>
                                    {{ number_format($servicio->valoraciones_publicadas_avg_estrellas, 1) }} de 5
                                    · {{ $servicio->valoraciones_publicadas_count }} {{ $servicio->valoraciones_publicadas_count === 1 ? 'valoración' : 'valoraciones' }}
                                </p>
                            @endif
                            <p class="servicio-descripcion">{{ $servicio->descripcion }}</p>
                            <div class="servicio-resumen">
                                <strong>L {{ number_format((float) $servicio->precio, 2) }}</strong>
                                <span>{{ $servicio->duracion_minutos }} min</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endcomponent
        @if ($servicios->contains(static fn ($servicio) => $servicio->imagen_ruta))
            <p class="servicios-nota-fotografias">Las fotografías de muestra son ilustrativas.</p>
        @endif
    </div>
@endsection
