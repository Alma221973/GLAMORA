@extends('layouts.admin')
@section('title', 'Calendario de citas · GLAMORA')
@section('content')
<div class="clientes-pagina agenda-interna">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>Calendario de citas</h1><p>Hora local de Honduras</p></div>
        <a class="button button-outline" href="{{ route('reservaciones.index') }}">Ver directorio</a>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET" action="{{ route('reservaciones.calendario') }}">
        <label class="field">Fecha <input class="control" type="date" name="fecha" value="{{ request('fecha', $inicio->toDateString()) }}"></label>
        <label class="field">Vista <select class="control" name="vista"><option value="dia" @selected($modo === 'dia')>Día</option><option value="semana" @selected($modo === 'semana')>Semana</option></select></label>
        @if ($personal->isNotEmpty())
            <label class="field">Empleado <select class="control" name="empleado_id"><option value="">Todos</option>@foreach ($personal as $persona)<option value="{{ $persona->id }}" @selected(request('empleado_id') == $persona->id)>{{ $persona->referencia() }} · {{ $persona->nombre }}</option>@endforeach</select></label>
        @endif
        <button class="button button-primary">Buscar</button>
    </form>
    <nav class="clientes-acciones reserva-pasos" aria-label="Navegar calendario">
        <a class="button button-outline" href="{{ route('reservaciones.calendario', ['fecha' => $inicio->subDays($dias)->toDateString(), 'vista' => $modo, 'empleado_id' => request('empleado_id')]) }}">Anterior</a>
        <a class="button button-outline" href="{{ route('reservaciones.calendario', ['vista' => $modo, 'empleado_id' => request('empleado_id')]) }}">Hoy</a>
        <a class="button button-outline" href="{{ route('reservaciones.calendario', ['fecha' => $inicio->addDays($dias)->toDateString(), 'vista' => $modo, 'empleado_id' => request('empleado_id')]) }}">Siguiente</a>
    </nav>
    <div class="agenda-dias">
        @for ($i = 0; $i < $dias; $i++)
            @php($dia = $inicio->addDays($i))
            <section class="agenda-dia">
                <h2>{{ ucfirst($dia->locale('es')->isoFormat('dddd D [de] MMMM')) }}</h2>
                @php($tramos = $citas->flatMap(fn ($cita) => $cita->detalles->map(fn ($detalle) => [$cita, $detalle]))->filter(fn ($par) => $par[1]->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->isSameDay($dia) && (!request('empleado_id') || auth()->user()->role === \App\Enums\UserRole::Empleado || $par[1]->empleado_id == request('empleado_id')))->sortBy(fn ($par) => $par[1]->inicio_at->timestamp))
                @forelse ($tramos as [$cita, $detalle])
                    <a class="reserva-turno" href="{{ route('reservaciones.show', $cita) }}">
                        <strong>{{ $detalle->inicio_at->timezone('America/Tegucigalpa')->format('H:i') }} – {{ $detalle->fin_at->timezone('America/Tegucigalpa')->format('H:i') }}</strong>
                        <span><b><x-identidad-admin :registro="$detalle->servicio" /></b>
                            @unless(auth()->user()->role === \App\Enums\UserRole::Empleado)
                                <small><x-identidad-admin :registro="$cita->cliente" /></small>
                            @endunless
                        </span>
                        <span><x-identidad-admin :registro="$detalle->empleado" /></span>
                        <span class="reserva-estado estado-{{ $cita->estado }}">{{ ucfirst(str_replace('_',' ',$cita->estado)) }}</span>
                    </a>
                @empty
                    <p>Sin citas</p>
                @endforelse
            </section>
        @endfor
    </div>
</div>
@endsection
