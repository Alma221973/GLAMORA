@extends($enLinea ? 'layouts.public' : 'layouts.admin')
@section('title', ($cita ? 'Reprogramar cita' : 'Reservar cita').' · GLAMORA')
@section('content')
@php
    $volver = $enLinea ? 'reservaciones.mias' : 'reservaciones.index';
    $ruta = $cita ? ($enLinea ? 'reservaciones.mias.update' : 'reservaciones.update') : ($enLinea ? 'reservaciones.online.store' : 'reservaciones.store');
    $opciones = $empleados->flatMap(fn ($empleado) => $empleado->servicios->map(fn ($servicio) => [
        'empleado_id' => $empleado->id, 'servicio_id' => $servicio->id, 'texto' => $servicio->nombre.' · '.$empleado->nombre,
    ]));
    $preseleccion = $cotizados->map(fn ($servicio) => ['servicio_id' => $servicio['id'], 'nombre_cotizado' => $servicio['nombre']])->values()->all();
    $filas = old('detalles', $cita?->detalles()->orderBy('orden')->get(['empleado_id','servicio_id'])->toArray() ?? ($preseleccion ?: [[]]));
@endphp
<div class="container clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>{{ $cita ? 'Reprogramar cita' : 'Reservar cita' }}</h1>
        <a href="{{ route($volver) }}">Volver a reservaciones</a>
    </div></header>
    @include('reservaciones.mensajes')
    @if ($sinProfesional->isNotEmpty())
        <p class="notice">Estos servicios cotizados aún no tienen un profesional habilitado: {{ $sinProfesional->pluck('nombre')->join(', ') }}.</p>
    @endif
    @if ($cotizados->isNotEmpty())
        <p class="notice">Tu selección está preparada. Elige un profesional por servicio y consulta los horarios disponibles.</p>
    @endif
    @if (!config('reservaciones.horario_salon') || $opciones->isEmpty())
        <p class="notice" role="status">Todavía no hay horarios disponibles para reservar.</p>
    @else
        <noscript><p class="notice">Activa JavaScript para consultar horarios y seleccionar una hora.</p></noscript>
        <form class="card reserva-formulario" method="POST" action="{{ $cita ? route($ruta, $cita) : route($ruta) }}" data-reserva-form data-disponibilidad="{{ route($enLinea ? 'reservaciones.online.disponibles' : 'reservaciones.disponibles') }}" data-cita="{{ $cita?->id }}">
            @csrf
            @if ($cita) @method('PUT') @else <input type="hidden" name="clave_solicitud" value="{{ old('clave_solicitud', $clave) }}"> @endif
            @if (! $enLinea && ! $cita)
                <label class="field">Cliente <select class="control" name="cliente_id" required><option value="">Selecciona un cliente</option>@foreach ($clientes as $cliente)<option @selected((int) old('cliente_id') === $cliente->id) value="{{ $cliente->id }}">{{ $cliente->nombre }}</option>@endforeach</select></label>
            @endif
            @if ($requiereTelefono)
                <label class="field">Teléfono de contacto <input class="control" type="tel" name="telefono" maxlength="25" autocomplete="tel" value="{{ old('telefono') }}" required></label>
            @endif
            <fieldset class="reserva-tramos" data-tramos>
                <legend>Servicios y profesionales</legend>
                @foreach ($filas as $indice => $fila)
                    @include('reservaciones.tramo', ['fila' => $fila, 'indice' => $indice])
                @endforeach
            </fieldset>
            <template data-tramo-nuevo>@include('reservaciones.tramo', ['fila' => [], 'indice' => '__indice__'])</template>
            <button type="button" class="button button-outline" data-agregar>Agregar otro servicio</button>
            <label class="field">Fecha en Honduras <input class="control" type="date" data-fecha value="{{ substr(old('inicio', $cita?->inicio_at?->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)?->format('Y-m-d') ?? ''),0,10) }}" required></label>
            <button type="button" class="button button-outline" data-consultar>Ver horarios disponibles</button>
            <p data-estado role="status" aria-live="polite"></p>
            <label class="field">Horario disponible <select class="control" name="inicio" required data-hora data-previa="{{ old('inicio') }}"><option value="">Consulta los horarios primero</option></select></label>
            <button class="button button-primary">{{ $cita ? 'Guardar reprogramación' : 'Confirmar solicitud' }}</button>
        </form>
        <script src="{{ asset('reservaciones.js') }}" defer></script>
    @endif
</div>
@endsection
