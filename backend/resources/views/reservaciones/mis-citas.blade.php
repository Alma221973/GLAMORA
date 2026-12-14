<nav class="citas-tabs" aria-label="Mis citas">
    @foreach (['proximas'=>'Próximas citas','valorar'=>'Valoración','historial'=>'Historial'] as $clave => $nombre)
        <a href="{{ route($indice, ['vista'=>$clave, 'q'=>request('q')]) }}" @if($vista === $clave) aria-current="page" @endif>{{ $nombre }}</a>
    @endforeach
</nav>
<form class="citas-buscar" action="{{ route($indice) }}" method="get">
    <input type="hidden" name="vista" value="{{ $vista }}">
    <input class="control" type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Buscar servicio o profesional" aria-label="Servicio o profesional">
    <button class="button button-primary">Buscar</button>
    <a class="button button-outline" href="{{ route($indice, ['vista'=>$vista]) }}">Limpiar</a>
</form>
<div class="reserva-lista">
    @forelse($citas as $cita)
        @php
            $fecha = $cita->inicio_at->timezone(\App\Models\Reservacion::ZONA_HORARIA);
            $total = $cita->detalles->sum(fn ($d) => \App\Actions\GestionarComercio::centavos($d->precio_acordado));
        @endphp
        @if($vista === 'valorar')
            @foreach($cita->detalles->unique('servicio_id') as $detalle)
                @continue($opiniones->has($cita->id.':'.$detalle->servicio_id))
                <article class="card cita-personal">
                    <div class="cita-linea">
                        @php($servicio = $detalle->servicio)
                        @if($servicio && !$servicio->trashed() && $servicio->estado === 'activo')
                            @include('servicios.imagen')
                        @endif
                        <div><strong>{{ $detalle->empleado?->nombre }}</strong><br>{{ $fecha->locale('es')->translatedFormat('d M Y · H:i') }}</div>
                    </div>
                    <details open class="valorar-servicio">
                        <summary>Valorar {{ $detalle->servicio?->nombre }}</summary>
                        <form class="reserva-formulario" method="POST" action="{{ route('fidelidad.valorar') }}">
                            @csrf
                            <input type="hidden" name="reservacion_id" value="{{ $detalle->reservacion_id }}">
                            <input type="hidden" name="servicio_id" value="{{ $detalle->servicio_id }}">
                            <fieldset>
                                <legend>¿Cómo fue tu experiencia?</legend>
                                <div class="fidelidad-estrellas">
                                    @foreach (range(1,5) as $estrella)
                                        <label><input type="radio" name="estrellas" required value="{{ $estrella }}"> {{ $estrella }} <span aria-hidden="true">★</span><span class="sr-only"> de 5 estrellas</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <label class="field">Comentario (opcional) <textarea class="control" name="comentario" maxlength="500"></textarea></label>
                            <button class="button button-primary">Enviar valoración</button>
                        </form>
                    </details>
                </article>
            @endforeach
            @continue
        @endif
        <article class="card cita-personal">
            <header>
                <h2><span class="sr-only">Mi cita · </span>{{ $fecha->locale('es')->translatedFormat('d M Y · H:i') }}</h2>
                <span class="reserva-estado estado-{{ $cita->estado }}">{{ $cita->estado === 'no_asistio' ? 'Sin asistencia' : ucfirst($cita->estado) }}</span>
            </header>
            @foreach ($cita->detalles as $detalle)
                @php($valorada = $opiniones->get($cita->id.':'.$detalle->servicio_id))
                <div class="cita-linea">
                    @php($servicio = $detalle->servicio)
                    @if($servicio && !$servicio->trashed() && $servicio->estado === 'activo')
                        @include('servicios.imagen')
                    @else
                        <div class="servicio-imagen"><x-brand-leaves /></div>
                    @endif
                    <div><strong>{{ $servicio?->nombre }}</strong><br>{{ $detalle->empleado?->nombre }} · {{ $detalle->duracion_minutos }} min
                        @if($valorada && !$valorada->trashed())
                            <div class="estrellas-leidas" aria-label="{{ $valorada->estrellas }} de 5 estrellas">{{ str_repeat('★', $valorada->estrellas).str_repeat('☆', 5-$valorada->estrellas) }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
            <footer>
                <strong>Total de la cita · L {{ \App\Actions\GestionarComercio::importe($total) }}</strong>
                @if($cita->estado === 'completada' && $cita->venta?->estado === 'finalizada' && $cita->venta->cliente_id === $cita->cliente_id)
                    <a class="button button-primary" href="{{ route('comercio.factura-cita', $cita->venta) }}">Ver factura</a>
                @endif
                <a class="button button-outline" href="{{ route('reservaciones.mias.show', $cita) }}">Ver cita →</a>
            </footer>
        </article>
    @empty
        <section class="card empty-panel">
            <x-brand-leaves />
            <h2>{{ request()->filled('q') ? 'No encontramos coincidencias' : ($vista === 'proximas' ? 'No tienes citas próximas' : ($vista === 'valorar' ? 'Estás al día con tus valoraciones' : 'No hay citas en esta sección')) }}</h2>
            @if(request()->filled('q'))<p>Prueba con otro servicio o profesional.</p>
            @elseif($vista === 'proximas')<a class="button button-outline" href="{{ route('servicios.catalogo') }}">Explorar servicios</a>@endif
        </section>
    @endforelse
</div>
@if($otras?->total())
    <details class="card puntos-historial" @if(request()->has('otras')) open @endif>
        <summary>Citas canceladas o sin asistencia ({{ $otras->total() }})</summary>
        @foreach($otras as $otra)
            <p class="reserva-fila">
                {{ $otra->inicio_at->timezone('America/Tegucigalpa')->format('d/m/Y') }} · {{ $otra->detalles->pluck('servicio.nombre')->join(', ') }}
                <span>{{ $otra->estado === 'cancelada' ? 'Cancelada' : 'Sin asistencia' }}</span>
                <a href="{{ route('reservaciones.mias.show', $otra) }}">Ver cita</a>
            </p>
        @endforeach
        @include('comercio.paginacion', ['paginas'=>$otras])
    </details>
@endif
