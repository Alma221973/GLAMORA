@extends('layouts.public')
@section('title','Mi fidelidad · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera">
        <div><h1>Mi fidelidad</h1><p>Consulta tus puntos, cortesías y valoraciones.</p></div>
        <a class="button button-outline" href="{{ route('servicios.catalogo') }}">Ver servicios</a>
    </header>
    @include('reservaciones.mensajes')
    <div class="fidelidad-panel">
        <section class="fidelidad-tarjeta" aria-labelledby="tarjeta-titulo">
            <div class="fidelidad-marca"><x-brand-leaves /><h2 id="tarjeta-titulo">Tarjeta GLAMORA</h2></div>
            <div><p class="fidelidad-titular">{{ $cliente->nombre }}</p><strong class="fidelidad-saldo">{{ number_format($saldo['disponible']) }}</strong> <span>puntos disponibles</span></div>
            <p>{{ number_format($saldo['acumulado']) }} puntos acumulados</p>
            @if ($saldo['por_compensar'])
                <p>{{ number_format($saldo['por_compensar']) }} puntos por compensar con tus próximas compras.</p>
            @endif
        </section>
        <section class="card reserva-formulario" aria-labelledby="beneficios-titulo">
            <h2 id="beneficios-titulo">Tus cortesías</h2>
            @if ($cumpleanos['saludo'])
                <div class="notice"><strong>{{ $cumpleanos['saludo'] }}</strong>
                    <p>{{ $cumpleanos['disponible'] ? $cumpleanos['beneficio'].' disponible este mes.' : 'El beneficio de este año no está disponible.' }}</p>
                </div>
            @endif
            <ul class="fidelidad-cortesias" role="list">
                @foreach ($beneficios as $beneficio)
                    <li class="reserva-fila"><strong>{{ $beneficio['nombre'] }}</strong>
                        <span class="reserva-estado">{{ $beneficio['puntos'] }} puntos</span>
                        <small>{{ $saldo['disponible'] >= $beneficio['puntos'] ? 'Disponible para confirmar en caja' : 'Te faltan '.($beneficio['puntos']-$saldo['disponible']).' puntos' }}</small></li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="card reserva-formulario reserva-pasos" aria-labelledby="valorar-titulo">
        <h2 id="valorar-titulo">Valora tus servicios</h2>
        @forelse ($elegibles as $detalle)
            <details>
                <summary>{{ $detalle->servicio?->nombre }} · Cita #{{ $detalle->reservacion_id }}</summary>
                <form class="reserva-formulario" method="POST" action="{{ route('fidelidad.valorar') }}">
                    @csrf
                    <input type="hidden" name="reservacion_id" value="{{ $detalle->reservacion_id }}">
                    <input type="hidden" name="servicio_id" value="{{ $detalle->servicio_id }}">
                    <fieldset>
                        <legend>Calificación</legend>
                        <div class="fidelidad-estrellas">
                            @foreach (range(1,5) as $estrella)
                                <label><input type="radio" name="estrellas" required value="{{ $estrella }}"> {{ $estrella }} <span aria-hidden="true">★</span><span class="sr-only"> de 5 estrellas</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    <label class="field">Comentario (opcional) <textarea class="control" name="comentario" maxlength="500"></textarea></label>
                    <button class="button button-primary">Enviar valoración</button>
                </form>
            </details>
        @empty <p>No tienes servicios pendientes de valorar.</p>@endforelse
        @include('comercio.paginacion',['paginas'=>$elegibles])
    </section>

    <div class="fidelidad-panel">
        <section class="card" aria-labelledby="movimientos-titulo"><h2 id="movimientos-titulo">Historial de puntos</h2>
            @forelse ($movimientos as $movimiento)
                <p class="reserva-fila"><span>{{ ucfirst(str_replace('_',' ',$movimiento->tipo)) }}<br><small>{{ $movimiento->created_at->setTimezone('America/Tegucigalpa')->format('d/m/Y') }}</small></span>
                    <strong>{{ $movimiento->puntos > 0 ? '+' : '' }}{{ $movimiento->puntos }}</strong></p>
            @empty <p>Aún no tienes movimientos.</p>@endforelse
            @include('comercio.paginacion',['paginas'=>$movimientos])
        </section>
        <section class="card" aria-labelledby="valoraciones-titulo"><h2 id="valoraciones-titulo">Mis valoraciones</h2>
            @forelse ($valoraciones as $v)
                <p><strong>{{ $v->servicio?->nombre }}</strong> · {{ $v->estrellas }} de 5 · {{ ucfirst($v->estado) }}</p>
            @empty <p>Aún no has enviado valoraciones.</p>@endforelse
            @include('comercio.paginacion',['paginas'=>$valoraciones])
        </section>
    </div>
</div>
@endsection
