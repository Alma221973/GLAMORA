@extends(auth()->user()->role === \App\Enums\UserRole::Cliente ? 'layouts.public' : 'layouts.admin')
@section('title', (auth()->user()->role === \App\Enums\UserRole::Cliente ? 'Mi cita' : 'Cita #'.$cita->id).' · GLAMORA')
@section('content')
@php
    $cliente = auth()->user()->role === \App\Enums\UserRole::Cliente;
    $operar = auth()->user()->can('operar', \App\Models\Reservacion::class);
    $vigente = in_array($cita->estado, ['pendiente','confirmada'], true) && $cita->inicio_at->isFuture();
@endphp
<div class="container clientes-pagina">
    @if ($cliente)
        @php
            $zona = \App\Models\Reservacion::ZONA_HORARIA;
            $fecha = $cita->inicio_at->timezone($zona)->locale('es');
            $total = $cita->detalles->sum(fn ($d) => \App\Actions\GestionarComercio::centavos($d->precio_acordado));
        @endphp
        <a class="retiro-volver" href="{{ route('reservaciones.mias') }}">← Mis reservaciones</a>
        @include('reservaciones.mensajes')
        <header class="retiro-portada mi-cita-portada">
            <x-brand-leaves />
            <p>Mi cita</p>
            <h1>{{ ucfirst($fecha->translatedFormat('l d \d\e F')) }}</h1>
            <div>{{ $fecha->format('Y · H:i') }} – {{ $cita->fin_at->timezone($zona)->format('H:i') }} · {{ $cita->detalles->sum('duracion_minutos') }} min</div>
        </header>
        <div class="checkout-grid retiro-grid mi-cita-grid">
            <section class="card retiro-productos">
                <h2>Servicios de tu cita</h2>
                @foreach ($cita->detalles as $detalle)
                    @php($servicio = $detalle->servicio)
                    <article class="retiro-linea">
                        @if ($servicio && !$servicio->trashed() && $servicio->estado === 'activo')
                            @include('servicios.imagen')
                        @else
                            <div class="servicio-imagen"><x-brand-leaves /></div>
                        @endif
                        <div>
                            <small class="referencia">{{ $detalle->inicio_at->timezone($zona)->format('H:i') }} · {{ $detalle->duracion_minutos }} min</small>
                            <h3>{{ $servicio?->nombre }}</h3>
                            <p>Con {{ $detalle->empleado?->nombre }}</p>
                        </div>
                        <strong>L {{ $detalle->precio_acordado }}</strong>
                    </article>
                @endforeach
            </section>
            <div class="card retiro-resumen">
                <h2>Resumen</h2>
                <span class="reserva-estado">{{ match ($cita->estado) {
                    'pendiente' => 'Pendiente de confirmación', 'no_asistio' => 'Sin asistencia',
                    default => ucfirst($cita->estado)
                } }}</span>
                <div class="retiro-importe">Total de servicios<strong>L {{ \App\Actions\GestionarComercio::importe($total) }}</strong></div>
    @else
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>{{ $cliente ? 'Mi cita' : 'Cita '.$cita->referencia() }}</h1><p><span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$cita->estado)) }}</span></p>
        <a class="clientes-volver" href="{{ route($cliente ? 'reservaciones.mias' : 'reservaciones.index') }}"><span aria-hidden="true">←</span> Volver a reservaciones</a>
    </div></header>
    @include('reservaciones.mensajes')
    <div class="card reserva-formulario cita-operacion">
        <header>
            <p class="clientes-ceja">{{ $cita->inicio_at->timezone('America/Tegucigalpa')->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY') }}</p>
            @if ($operar)<h2><x-identidad-admin :registro="$cita->cliente" /></h2>@endif
        </header>
        @include('reservaciones.itinerario', ['ampliado' => true, 'mostrarPrecio' => $operar])
        @if ($operar)
            @php($importe = $cita->detalles->sum(fn ($d) => \App\Actions\GestionarComercio::centavos($d->precio_acordado)))
            <div class="caja-importe"><span>Total de servicios · {{ $cita->detalles->sum('duracion_minutos') }} min</span>
                <strong>L {{ \App\Actions\GestionarComercio::importe($importe) }}</strong>
            </div>
        @endif
        @if (! $cliente && $cita->estado === 'completada')
            @can('operar', \App\Models\Venta::class)
                @php($ventaCita = $cita->venta()->withTrashed()->first())
                @if ($ventaCita)
                    @can('view', $ventaCita)
                        @if ($ventaCita->trashed())
                            <p>La venta está archivada. Solicita su restauración antes de continuar.</p>
                        @else
                            <a class="button button-outline" href="{{ route('comercio.ventas.show', $ventaCita) }}">Ver venta · {{ \App\Models\Venta::ETIQUETAS[$ventaCita->estado] }}</a>
                        @endif
                    @endcan
                @elseif ($cita->cliente && ! $cita->cliente->trashed())
                    <a class="button button-primary" href="{{ route('comercio.pos', ['cita' => $cita->id]) }}">Cobrar esta cita →</a>
                @endif
            @endcan
        @endif

    @endif
        <div class="clientes-acciones">
            @if (($operar || $cliente) && $vigente)
                <a class="button {{ $cliente ? 'button-primary' : 'button-outline' }}" href="{{ route($cliente ? 'reservaciones.mias.edit' : 'reservaciones.edit', $cita) }}">Reprogramar</a>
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
                    <form method="POST" action="{{ route('reservaciones.completar', $cita->id) }}">@csrf<button class="button button-primary">Marcar como atendida</button></form>
                @endif
                <form method="POST" onsubmit="return confirm('¿Registrar que el cliente no asistió a la cita?')" action="{{ route('reservaciones.no-asistio', $cita->id) }}">@csrf<button class="button button-outline">No asistió</button></form>
            @endif
            @can('administrar', \App\Models\Reservacion::class)
                @if (in_array($cita->estado, ['cancelada', 'no_asistio'], true))
                    <form method="POST" action="{{ route('reservaciones.destroy', $cita) }}" onsubmit="return confirm('¿Eliminar esta cita del listado?')">
                        @csrf @method('DELETE') <button class="button button-outline ficha-eliminar">Eliminar cita</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>
    @if ($cliente)</div>@endif
</div>
@endsection
