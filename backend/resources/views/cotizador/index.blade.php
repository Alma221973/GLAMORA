@extends('layouts.public')

@section('title', 'Cotizador de servicios · GLAMORA')

@section('content')
<div class="container page-wrap">
    <header class="page-hero">
        <div><p class="eyebrow">Servicios de belleza</p>
            <h1>Arma tu cotización</h1>
            <p>Elige los servicios que te interesan y consulta cuánto costarían y cuánto tiempo tomarían.</p></div>
        <a class="button button-outline" href="{{ route('servicios.catalogo') }}">Ver catálogo</a>
    </header>
    @include('reservaciones.mensajes')
    @if ($servicios->isEmpty())
        <section class="card empty-panel"><h2>No hay servicios disponibles</h2><p>Vuelve a consultar el catálogo más adelante.</p></section>
    @else
        @php($seleccion = array_column($cotizacion['servicios'], 'id'))
        <form class="cotizador-grid" method="GET" action="{{ route('cotizador') }}" data-cotizador data-csrf="{{ csrf_token() }}">
            <a class="cotizador-acceso-resumen" href="#tu-cotizacion">
                <span>Ver mi cotización</span>
                <strong data-cotizacion-total-movil>L {{ $cotizacion['total'] }}</strong>
            </a>
            <section aria-labelledby="servicios-cotizacion">
                <div class="section-heading"><h2 id="servicios-cotizacion">Elige tus servicios</h2><span data-cotizacion-conteo>{{ count($seleccion) }} de 10 seleccionados</span></div>
                @php($grupos = $servicios->groupBy('categoria'))
                <nav class="cotizar-categorias" aria-label="Categorías de servicios">
                    @foreach ($grupos as $categoria => $grupo)
                        <button type="button" aria-pressed="false" data-grupo="grupo-{{ $loop->index }}">
                            <span class="categoria-mini">
                                @php($foto = $grupo->firstWhere('imagen_ruta', '!=', null))
                                @if($foto)<img src="{{ route('servicios.imagen', $foto) }}" alt="" width="46" height="46">@else<x-brand-leaves />@endif
                            </span>
                            <span>{{ $categoria }}<small>{{ $grupo->count() }} {{ $grupo->count() === 1 ? 'servicio' : 'servicios' }}</small></span>
                        </button>
                    @endforeach
                    <button type="button" aria-pressed="true" data-grupo="">Todos <small>{{ $servicios->count() }} servicios</small></button>
                </nav>
                <div class="cotizar-grupos">
                @foreach ($grupos as $categoria => $grupo)
                <section class="{{ $grupo->count() > 1 ? 'grupo-amplio' : '' }}">
                <h3 class="cotizar-titulo" id="grupo-{{ $loop->index }}">{{ $categoria }}</h3>
                <div class="cotizador-opciones">
                    @foreach ($grupo as $servicio)
                        <article class="card cotizador-opcion">
                            @include('servicios.imagen')
                            <span class="cotizador-detalle">
                                <span class="clientes-ceja">{{ $servicio->categoria }}</span>
                                <strong>{{ $servicio->nombre }}</strong>
                                <span>L {{ $servicio->precio }} · {{ $servicio->duracion_minutos }} min</span>
                                <label class="cotizador-elegir">
                                    <input type="checkbox" name="servicios[]" value="{{ $servicio->id }}" data-nombre="{{ $servicio->nombre }}"
                                        data-centavos="{{ \App\Actions\GestionarComercio::centavos($servicio->precio) }}"
                                        data-minutos="{{ $servicio->duracion_minutos }}" @checked(in_array($servicio->id, $seleccion, true))>
                                    <span data-accion>Agregar</span> <span class="sr-only">{{ $servicio->nombre }}</span>
                                </label>
                            </span>
                        </article>
                    @endforeach
                </div>
                </section>
                @endforeach
                </div>
            </section>
            <aside id="tu-cotizacion" class="card cotizador-resumen" aria-labelledby="resumen-cotizacion" tabindex="-1">
                <h2 id="resumen-cotizacion">Tu cotización</h2>
                <p>Estimación de precio y duración. La cita solo se confirma en Reservaciones.</p>
                <ul class="cotizador-lineas" role="list" data-cotizacion-lineas>
                    @forelse ($cotizacion['servicios'] as $linea)
                        <li><span>{{ $linea['nombre'] }}</span><strong>L {{ $linea['precio'] }}</strong></li>
                    @empty <li>Selecciona un servicio para comenzar.</li>@endforelse
                </ul>
                <div class="cotizador-totales" aria-live="polite" aria-atomic="true">
                    <div><span>Total estimado</span><strong data-cotizacion-total>L {{ $cotizacion['total'] }}</strong></div>
                    <div><span>Duración aproximada</span><strong data-cotizacion-duracion>{{ $cotizacion['duracion_minutos'] }} min</strong></div>
                </div>
                <button class="button button-primary" type="submit" data-cotizacion-calcular>Calcular cotización</button>
                @if (config('reservaciones.horario_salon') && (auth()->guest() || auth()->user()->can('reservar-en-linea')))
                    <button class="button button-primary" type="submit" formaction="{{ route('reservaciones.online') }}" data-cotizacion-reservar @disabled(!$seleccion)>Continuar a Reservaciones <span aria-hidden="true">→</span></button>
                @endif
                <a class="button button-outline" href="{{ route('cotizador') }}" data-cotizacion-limpiar>Restablecer</a>
                <p data-cotizacion-aviso role="status"></p>
            </aside>
        </form>
        <script defer src="{{ asset('cotizador.js') }}"></script>
    @endif
</div>
@endsection
