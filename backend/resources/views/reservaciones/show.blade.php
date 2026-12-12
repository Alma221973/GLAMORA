@extends(auth()->user()->role === \App\Enums\UserRole::Cliente ? 'layouts.public' : 'layouts.admin')
@section('title', 'Cita #'.$cita->id.' · GLAMORA')
@section('content')
@php
    $cliente = auth()->user()->role === \App\Enums\UserRole::Cliente;
    $operar = auth()->user()->can('operar', \App\Models\Reservacion::class);
    $vigente = in_array($cita->estado, ['pendiente','confirmada'], true) && $cita->inicio_at->isFuture();
@endphp
<div class="container clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>Cita #{{ $cita->id }}</h1><p><span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$cita->estado)) }}</span></p>
        <a href="{{ route($cliente ? 'reservaciones.mias' : 'reservaciones.index') }}">Volver a reservaciones</a>
    </div></header>
    @include('reservaciones.mensajes')
    <div class="card reserva-formulario">
        @if ($operar || $cliente)<h2>{{ $cita->cliente?->nombre }}</h2>@endif
        <ul class="reserva-lista" role="list">
            @foreach ($cita->detalles as $detalle)
                <li><strong>{{ $detalle->servicio?->nombre }}</strong> · {{ $detalle->empleado?->nombre }}
                    <p>{{ $detalle->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('d/m/Y · H:i') }} · {{ $detalle->duracion_minutos }} min
                    @if ($operar || $cliente) · L {{ $detalle->precio_acordado }} @endif</p></li>
            @endforeach
        </ul>
        <div class="clientes-acciones">
            @if (($operar || $cliente) && $vigente)
                <a class="button button-outline" href="{{ route($cliente ? 'reservaciones.mias.edit' : 'reservaciones.edit', $cita) }}">Reprogramar</a>
            @endif
            @if (($operar && in_array($cita->estado, ['pendiente', 'confirmada'], true)) || ($cliente && $vigente))
                <form method="POST" action="{{ route($cliente ? 'reservaciones.mias.cancelar' : 'reservaciones.cancelar', $cita->id) }}" onsubmit="return confirm('¿Cancelar esta cita?')">
                    @csrf<button class="button button-outline">Cancelar cita</button>
                </form>
            @endif
            @if ($operar && $vigente && $cita->estado === 'pendiente')
                <form method="POST" action="{{ route('reservaciones.confirmar', $cita->id) }}">@csrf<button class="button button-primary">Confirmar cita</button></form>
            @endif
            @if ($operar && $cita->estado === 'confirmada' && $cita->inicio_at->isPast())
                @if ($cita->fin_at->isPast())
                    <form method="POST" action="{{ route('reservaciones.completar', $cita->id) }}">@csrf<button class="button button-primary">Completar</button></form>
                @endif
                <form method="POST" action="{{ route('reservaciones.no-asistio', $cita->id) }}">@csrf<button class="button button-outline">No asistió</button></form>
            @endif
            @can('administrar', \App\Models\Reservacion::class)
                @if ($cita->estado === 'cancelada')
                    <form method="POST" action="{{ route('reservaciones.destroy', $cita) }}" onsubmit="return confirm('¿Enviar esta cita a la papelera?')">
                        @csrf @method('DELETE') <button class="button button-outline">Enviar a papelera</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>
</div>
@endsection
