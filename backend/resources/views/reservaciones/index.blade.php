@extends(auth()->user()->role === \App\Enums\UserRole::Cliente ? 'layouts.public' : 'layouts.admin')
@section('title', ($papelera ? 'Papelera de reservaciones' : 'Reservaciones').' · GLAMORA')
@section('content')
@php
    $cliente = auth()->user()->role === \App\Enums\UserRole::Cliente;
    $indice = $cliente ? 'reservaciones.mias' : ($papelera ? 'reservaciones.papelera' : 'reservaciones.index');
@endphp
<div class="container clientes-pagina">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $papelera ? 'Papelera de reservaciones' : ($cliente ? 'Mis reservaciones' : 'Reservaciones') }}</h1>
            <p>{{ $citas->total() }} {{ $citas->total() === 1 ? 'cita encontrada' : 'citas encontradas' }}</p></div>
        <div class="clientes-acciones">
            @if ($cliente)
                <a class="button button-primary" href="{{ route('reservaciones.online') }}">Reservar</a>
            @elseif ($papelera)
                <a class="button button-outline" href="{{ route('reservaciones.index') }}">Volver</a>
            @else
                <a class="button button-outline" href="{{ route('reservaciones.calendario') }}">Calendario</a>
                @can('operar', \App\Models\Reservacion::class)
                    <a class="button button-primary" href="{{ route('reservaciones.create') }}">Nueva cita</a>
                @endcan
                @can('administrar', \App\Models\Reservacion::class)
                    <a class="button button-outline" href="{{ route('reservaciones.papelera') }}">Papelera</a>
                @endcan
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET" action="{{ route($indice) }}">
        <label class="field">Buscar <input class="control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Número de cita"></label>
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach (\App\Models\Reservacion::ESTADOS as $estado)<option @selected(request('estado') === $estado) value="{{ $estado }}">{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>@endforeach</select></label>
        <label class="field">Origen <select class="control" name="origen"><option value="">Todos</option><option @selected(request('origen') === 'presencial') value="presencial">Presencial</option><option @selected(request('origen') === 'en_linea') value="en_linea">En línea</option></select></label>
        @unless (auth()->user()->role === \App\Enums\UserRole::Empleado)
            @unless ($cliente)
                <label class="field">Empleado <select class="control" name="empleado_id"><option value="">Todos</option>@foreach ($personal as $persona)<option @selected((string) $persona->id === request('empleado_id')) value="{{ $persona->id }}">{{ $persona->nombre }}</option>@endforeach</select></label>
            @endunless
        @endunless
        <label class="field">Desde <input class="control" type="date" name="desde" value="{{ request('desde') }}"></label>
        <label class="field">Hasta <input class="control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
        <label class="field">Por página <select class="control" name="per_page">@foreach ([10,20,50] as $cantidad)<option @selected((int) request('per_page', 10) === $cantidad)>{{ $cantidad }}</option>@endforeach</select></label>
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ route($indice) }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($citas as $cita)
            <article class="card reserva-fila">
                <div><strong>Cita #{{ $cita->id }}</strong> <span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$cita->estado)) }}</span>
                    @if (auth()->user()->role !== \App\Enums\UserRole::Empleado)<p>{{ $cita->cliente?->nombre }} · {{ $cita->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('d/m/Y · H:i') }}</p>@endif
                    @foreach ($cita->detalles as $detalle)<p>{{ $detalle->servicio?->nombre }} · {{ $detalle->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('H:i') }}</p>@endforeach
                </div>
                @if ($papelera)
                    <form method="POST" action="{{ route('reservaciones.restaurar', $cita->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                @else
                    <a class="button button-outline" href="{{ route($cliente ? 'reservaciones.mias.show' : 'reservaciones.show', $cita) }}">Ver cita</a>
                @endif
            </article>
        @empty
            <div class="card"><h2>No hay citas para mostrar</h2><p>Prueba con otros filtros o limpia los criterios.</p></div>
        @endforelse
    </div>
    @if ($citas->hasPages())
        <nav class="clientes-acciones" aria-label="Paginación de reservaciones">
            @if ($citas->previousPageUrl())<a class="button button-outline" href="{{ $citas->previousPageUrl() }}">Anterior</a>@endif
            <span>Página {{ $citas->currentPage() }} de {{ $citas->lastPage() }}</span>
            @if ($citas->nextPageUrl())<a class="button button-outline" href="{{ $citas->nextPageUrl() }}">Siguiente</a>@endif
        </nav>
    @endif
</div>
@endsection
