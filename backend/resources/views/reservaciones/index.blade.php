@extends(auth()->user()->role === \App\Enums\UserRole::Cliente ? 'layouts.public' : 'layouts.admin')
@section('title', ($papelera ? 'Papelera de reservaciones' : 'Reservaciones').' · GLAMORA')
@section('content')
@php
    $cliente = auth()->user()->role === \App\Enums\UserRole::Cliente;
    $indice = $cliente ? 'reservaciones.mias' : ($papelera ? 'reservaciones.papelera' : 'reservaciones.index');
@endphp
<div class="container clientes-pagina {{ $cliente ? '' : 'agenda-interna' }}">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $papelera ? 'Papelera de reservaciones' : ($cliente ? 'Mis reservaciones' : 'Reservaciones') }}</h1>
            <p>{{ $citas->total() }} {{ $citas->total() === 1 ? 'cita encontrada' : 'citas encontradas' }}</p></div>
        <div class="clientes-acciones">
            @if ($cliente)
                <a class="button button-primary" href="{{ route('reservaciones.online') }}">+ Nueva reservación</a>
            @elseif ($papelera)
                <a class="button button-outline" href="{{ route('reservaciones.index') }}">Volver</a>
            @else
                <a class="button button-outline" href="{{ route('reservaciones.calendario') }}">Calendario</a>
                @can('operar', \App\Models\Reservacion::class)
                    <a class="button button-primary" href="{{ route('reservaciones.create') }}">Nueva cita</a>
                @endcan
                @can('administrar', \App\Models\Reservacion::class)
                @endcan
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    @if ($cliente)
        @include('reservaciones.mis-citas')
    @else
    <form class="card reserva-filtros" method="GET" action="{{ route($indice) }}">
        <label class="field filtro-cita">Buscar cita <input type="search" class="control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="{{ auth()->user()->role === \App\Enums\UserRole::Empleado ? 'Servicio o número de cita' : 'Cliente, servicio o número de cita' }}"></label>
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach (\App\Models\Reservacion::ESTADOS as $estado)<option @selected(request('estado') === $estado) value="{{ $estado }}">{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>@endforeach</select></label>
        @unless (auth()->user()->role === \App\Enums\UserRole::Empleado)
            @unless ($cliente)
                <label class="field">Empleado <select class="control" name="empleado_id"><option value="">Todos</option>@foreach ($personal as $persona)<option @selected((string) $persona->id === request('empleado_id')) value="{{ $persona->id }}">{{ $persona->referencia() }} · {{ $persona->nombre }}</option>@endforeach</select></label>
            @endunless
        @endunless
        <label class="field">Por página <select class="control" name="per_page">@foreach ([10,20,50] as $cantidad)<option @selected((int) request('per_page', 10) === $cantidad)>{{ $cantidad }}</option>@endforeach</select></label>
        <div class="clientes-acciones"><button class="button button-primary">Buscar</button><a class="button button-outline" href="{{ route($indice) }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($citas as $cita)
            <article class="card ficha-operacion ficha-agenda">
                <div>
                    <div class="ficha-meta">
                        <strong>{{ $cita->referencia() }}</strong>
                        <span class="reserva-estado estado-{{ $cita->estado }}">{{ $cita->estado === 'no_asistio' ? 'No asistió' : ucfirst($cita->estado) }}</span>
                    </div>
                    @if (auth()->user()->role !== \App\Enums\UserRole::Empleado)
                        <h2><x-identidad-admin :registro="$cita->cliente" /></h2>
                    @endif
                    <time datetime="{{ $cita->inicio_at->toIso8601String() }}">{{ $cita->inicio_at->timezone('America/Tegucigalpa')->locale('es')->isoFormat('ddd D MMM YYYY') }}</time>
                </div>
                @include('reservaciones.itinerario', ['ampliado' => false, 'mostrarPrecio' => false])
                @if ($papelera)
                    <form method="POST" action="{{ route('reservaciones.restaurar', $cita->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                @else
                    <div class="clientes-acciones ficha-comercio-acciones">
                        <a class="button button-outline" href="{{ route($cliente ? 'reservaciones.mias.show' : 'reservaciones.show', $cita) }}">Ver cita</a>
                        @can('administrar', \App\Models\Reservacion::class)
                            @if (!$cliente && in_array($cita->estado, ['cancelada', 'no_asistio'], true))
                                <form method="POST" action="{{ route('reservaciones.destroy', $cita) }}" onsubmit="return confirm('¿Eliminar esta cita del listado?')">
                                    @csrf @method('DELETE')
                                    <button class="button button-outline ficha-eliminar">Eliminar cita</button>
                                </form>
                            @endif
                        @endcan
                    </div>
                @endif
            </article>
        @empty
            <div class="card"><h2>No hay citas para mostrar</h2><p>Prueba con otros filtros o limpia los criterios.</p></div>
        @endforelse
    </div>
    @endif
    @if ($citas->hasPages())
        <nav class="clientes-acciones" aria-label="Paginación de reservaciones">
            @if ($citas->previousPageUrl())<a class="button button-outline" href="{{ $citas->previousPageUrl() }}">Anterior</a>@endif
            <span>Página {{ $citas->currentPage() }} de {{ $citas->lastPage() }}</span>
            @if ($citas->nextPageUrl())<a class="button button-outline" href="{{ $citas->nextPageUrl() }}">Siguiente</a>@endif
        </nav>
    @endif
</div>
@endsection
