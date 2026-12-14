@extends('layouts.admin')
@section('title','Beneficios de caja · GLAMORA')
@section('content')
<div class="clientes-pagina">
    @php
        $puntos = $saldo['disponible'];
        $meta = collect($beneficios)->pluck('puntos')->filter(fn ($costo) => $costo > $puntos)->min();
    @endphp
    <a class="clientes-volver" href="{{ route('comercio.ventas.show',$venta) }}">← Volver a la venta</a>
    <header class="caja-saldo">
        <div>
            <small>GLAMORA · {{ $venta->referencia() }}</small>
            <h1>Beneficios de fidelidad</h1>
            <strong><x-identidad-admin :registro="$cliente" /></strong>
        </div>
        <div>
            <b>{{ $puntos }}</b> {{ $puntos === 1 ? 'punto disponible' : 'puntos disponibles' }}
            @if ($meta)
                <p>{{ $meta - $puntos === 1 ? 'Falta 1 punto' : 'Faltan '.($meta - $puntos).' puntos' }} para la próxima recompensa.</p>
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    <div class="caja-beneficios">
        <section class="card reserva-formulario">
            <h2>Canje de puntos</h2>
            @if ($canje)
                <p>{{ $canje->beneficio_nombre }} · {{ abs($canje->puntos) }} puntos · {{ $canje->reversion ? 'Compensado' : 'Registrado' }}</p>
                @if ($venta->estado==='anulada' && !$canje->reversion)
                    @can('administrar', \App\Models\ValoracionServicio::class)
                        <form method="POST" action="{{ route('fidelidad.beneficio',[$venta,'compensar']) }}" class="reserva-formulario">
                            @csrf <label><input type="checkbox" name="cortesia_no_entregada" value="1" required> Confirmo que la cortesía no fue entregada.</label>
                            <button class="button button-outline">Compensar canje</button>
                        </form>
                    @endcan
                @endif
            @elseif ($elegible)
                <p>Se puede canjear una cortesía por venta.</p>
                @foreach ($beneficios as $codigo => $beneficio)
                    @php($faltan = $beneficio['puntos'] - $puntos)
                    <article class="caja-premio">
                        <div>
                            <strong>{{ $beneficio['nombre'] }}</strong>
                            <span>{{ $beneficio['puntos'] }} puntos</span>
                        </div>
                        <progress aria-label="{{ $beneficio['nombre'] }}" max="{{ $beneficio['puntos'] }}"
                                  value="{{ min($puntos, $beneficio['puntos']) }}"></progress>
                        @if ($faltan > 0)
                            <small>{{ $faltan === 1 ? 'Falta 1 punto' : 'Faltan '.$faltan.' puntos' }}</small>
                        @else
                            <form method="POST" action="{{ route('fidelidad.beneficio',[$venta,'canjear']) }}">
                                @csrf
                                <button class="button button-primary" name="beneficio" value="{{ $codigo }}"
                                        aria-label="Confirmar canje de {{ $beneficio['nombre'] }} por {{ $beneficio['puntos'] }} puntos">Confirmar canje · {{ $beneficio['puntos'] }} puntos</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            @else <p>El canje requiere una venta elegible y cobrada.</p>@endif
        </section>
        <section class="card reserva-formulario">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M3 8h18v4H3zM5 12v9h14v-9M12 8v13M12 8C3 8 5 2 8 3q3 0 4 5c9 0 7-6 4-5q-3 0-4 5Z"/>
            </svg>
            <h2>Cortesía de cumpleaños</h2>
            <p>Una vez al año durante el mes de cumpleaños, sin descontar puntos.</p>
            @if ($uso)
                <p>{{ $uso->beneficio_nombre }} · {{ ucfirst($uso->estado) }}</p>
            @elseif ($elegible && $cumpleanos['disponible'])
                <p>{{ $cumpleanos['beneficio'] }}</p>
                <form method="POST" action="{{ route('fidelidad.beneficio',[$venta,'cumpleanos']) }}">@csrf<button class="button button-primary">Confirmar beneficio</button></form>
            @elseif (!$cliente->fecha_nacimiento)
                <p>Falta registrar la fecha de nacimiento en la ficha del cliente.</p>
            @elseif (!$elegible || !config('fidelidad.cumpleanos.activo'))
                <p>El beneficio no está disponible para esta venta.</p>
            @elseif ($cliente->fecha_nacimiento->month !== now('America/Tegucigalpa')->month)
                <p>Este mes no corresponde al cumpleaños del cliente.</p>
            @else
                <p>La cortesía de este año ya fue registrada.</p>
            @endif
        </section>
    </div>
</div>
@endsection
