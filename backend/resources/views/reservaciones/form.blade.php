@extends($enLinea ? 'layouts.public' : 'layouts.admin')
@section('title', ($cita ? 'Reprogramar cita' : 'Reservar cita').' · GLAMORA')
@section('content')
@php
    $volver = $enLinea ? 'reservaciones.mias' : 'reservaciones.index';
    $ruta = $cita ? ($enLinea ? 'reservaciones.mias.update' : 'reservaciones.update') : ($enLinea ? 'reservaciones.online.store' : 'reservaciones.store');
    $historicos = $cita?->detalles->keyBy('servicio_id');
    $opciones = $empleados->flatMap(fn ($empleado) => $empleado->servicios->map(fn ($servicio) => [
        'centavos' => \App\Actions\GestionarComercio::centavos($servicio->precio), 'minutos' => $servicio->duracion_minutos,
        'nombre' => $servicio->nombre, 'profesional' => $empleado->nombre,
        'categoria' => $servicio->categoria, 'empleado_id' => $empleado->id, 'servicio_id' => $servicio->id, 'texto' => $servicio->nombre.' · '.$empleado->nombre,
    ]));
    if ($historicos) {
        $opciones = $opciones->map(function ($opcion) use ($historicos) {
            if ($previo = $historicos->get($opcion['servicio_id'])) {
                $opcion['centavos'] = \App\Actions\GestionarComercio::centavos($previo->precio_acordado);
                $opcion['minutos'] = $previo->duracion_minutos;
            }
            return $opcion;
        });
    }
    $preseleccion = $cotizados->map(fn ($servicio) => ['servicio_id' => $servicio['id'], 'nombre_cotizado' => $servicio['nombre']])->values()->all();
    $filas = old('detalles', $cita?->detalles()->orderBy('orden')->get(['empleado_id','servicio_id'])->toArray() ?? ($preseleccion ?: [[]]));
@endphp
<div class="container clientes-pagina cita-nueva">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>{{ $cita ? 'Reprogramar cita' : 'Reservar cita' }}</h1>
        <a class="button button-outline" href="{{ route($volver) }}">← Volver a reservaciones</a>
    </div></header>
    @include('reservaciones.mensajes')
    @if ($sinProfesional->isNotEmpty())
        <p class="notice">Estos servicios cotizados aún no tienen un profesional habilitado: {{ $sinProfesional->pluck('nombre')->join(', ') }}.</p>
    @endif
    @if (!config('reservaciones.horario_salon') || $opciones->isEmpty())
        <p class="notice" role="status">Todavía no hay horarios disponibles para reservar.</p>
    @else
        <noscript><p class="notice">Activa JavaScript para consultar horarios y seleccionar una hora.</p></noscript>
        <form class="cita-grid" method="POST" action="{{ $cita ? route($ruta, $cita) : route($ruta) }}" data-reserva-form data-disponibilidad="{{ route($enLinea ? 'reservaciones.online.disponibles' : 'reservaciones.disponibles') }}" data-cita="{{ $cita?->id }}">
            @csrf
            @if ($cita) @method('PUT') @else <input type="hidden" name="clave_solicitud" value="{{ old('clave_solicitud', $clave) }}"> @endif
            <div class="cita-pasos">
                @unless($enLinea || $cita)
                    <section class="card">
                        <label class="field">Cliente
                            <select class="control" name="cliente_id" required>
                                <option value="">Buscar cliente</option>
                                @include('clientes.opciones')
                            </select>
                        </label>
                    </section>
                @endunless
                <section class="card">
                    <h2><span>1</span> {{ $enLinea ? 'Elige tus servicios' : 'Servicios y profesionales' }}</h2>
                    @if($enLinea && !$cita)<a class="cita-cotizar" data-editar-cotizacion href="{{ route('cotizador') }}">Ver catálogo por categoría →</a>@endif
            @if ($requiereTelefono)
                <label class="field">Teléfono de contacto <input class="control" type="tel" name="telefono" maxlength="25" autocomplete="tel" value="{{ old('telefono') }}" required></label>
            @endif
            <fieldset class="reserva-tramos" data-tramos>
                <legend class="sr-only">Servicios y profesionales</legend>
                @foreach ($filas as $indice => $fila)
                    @include('reservaciones.tramo', ['fila' => $fila, 'indice' => $indice])
                @endforeach
            </fieldset>
            <template data-tramo-nuevo>@include('reservaciones.tramo', ['fila' => [], 'indice' => '__indice__'])</template>
            <button type="button" class="button button-outline" data-agregar>Agregar otro servicio</button>
                </section>
                <section class="card">
                    <h2><span>2</span> Fecha y hora</h2>
                    <p>Horarios locales de Honduras</p>
            <label class="field">{{ $enLinea ? 'Día de tu cita' : 'Fecha en Honduras' }}
                <input class="control" type="date" data-fecha data-dias="{{ collect(config('reservaciones.horario_salon'))->filter()->keys()->join(',') }}" min="{{ now('America/Tegucigalpa')->toDateString() }}" value="{{ substr(old('inicio', $cita?->inicio_at?->setTimezone('America/Tegucigalpa')?->format('Y-m-d') ?? ''),0,10) }}" required>
            </label>
            <button type="button" class="button button-outline" data-consultar hidden>{{ $enLinea ? 'Volver a consultar' : 'Ver horarios disponibles' }}</button>
            <p data-estado role="status" aria-live="polite"></p>
            <div data-horas class="cita-horas" role="group" aria-label="Horas disponibles"></div>
                    <input type="hidden" name="inicio" data-hora>
                </section>
                </div>
                <aside class="card cita-resumen">
                    <p class="eyebrow">Tu selección</p>
                    <h2>Resumen de la cita</h2>
                    <div data-desglose></div>
                    <p data-cuando>Selecciona fecha y hora</p>
                    <output data-estimado @if($enLinea) data-url="{{ route('cotizador') }}" @endif aria-live="polite"></output>
                    @if($enLinea && !$cita)<p>Tu solicitud quedará pendiente de confirmación por el salón.</p>@endif
            <button class="button button-primary" disabled data-confirmar>{{ $cita ? 'Guardar reprogramación' : ($enLinea ? 'Solicitar cita' : 'Guardar cita') }}</button>
            </aside>
        </form>
            <dialog class="cita-selector" aria-labelledby="elegir-titulo">
                <header><h2 id="elegir-titulo"></h2><button type="button" aria-label="Cerrar">×</button></header>
                <input class="control" type="search" placeholder="Buscar por nombre" aria-label="Buscar por nombre">
                <div data-alternativas></div>
            </dialog>
        <script src="{{ asset('reservaciones.js') }}" defer></script>
    @endif
</div>
@endsection
