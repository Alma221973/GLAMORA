@extends('layouts.admin')
@section('title','Beneficios de caja · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>Beneficios en caja</h1><p>Venta #{{ $venta->id }} · {{ $saldo['disponible'] }} puntos disponibles</p>
        <a href="{{ route('comercio.ventas.show',$venta) }}">Volver a la venta</a></div></header>
    @include('reservaciones.mensajes')
    <div class="fidelidad-panel">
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
                <form method="POST" action="{{ route('fidelidad.beneficio',[$venta,'canjear']) }}" class="reserva-formulario">
                    @csrf
                    <label class="field">Cortesía <select class="control" name="beneficio" required><option value="">Selecciona</option>
                        @foreach ($beneficios as $codigo=>$beneficio)
                            <option value="{{ $codigo }}" @disabled($saldo['disponible'] < $beneficio['puntos'])>{{ $beneficio['nombre'] }} · {{ $beneficio['puntos'] }} puntos</option>
                        @endforeach
                    </select></label>
                    <button class="button button-primary">Confirmar canje</button>
                </form>
            @else <p>El canje requiere una venta elegible y cobrada.</p>@endif
        </section>
        <section class="card reserva-formulario">
            <h2>Cortesía de cumpleaños</h2>
            @if ($uso)
                <p>{{ $uso->beneficio_nombre }} · {{ ucfirst($uso->estado) }}</p>
            @elseif ($elegible && $cumpleanos['disponible'])
                <p>{{ $cumpleanos['beneficio'] }}</p>
                <form method="POST" action="{{ route('fidelidad.beneficio',[$venta,'cumpleanos']) }}">@csrf<button class="button button-primary">Confirmar beneficio</button></form>
            @else <p>El beneficio no está disponible para esta venta.</p>@endif
        </section>
    </div>
</div>
@endsection
