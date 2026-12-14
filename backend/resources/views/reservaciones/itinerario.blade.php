<ol class="itinerario" aria-label="Servicios de la cita">
    @foreach ($cita->detalles->sortBy('inicio_at') as $detalle)
        <li>
            <time datetime="{{ $detalle->inicio_at->toIso8601String() }}">{{ $detalle->inicio_at->timezone('America/Tegucigalpa')->format('H:i') }}</time>
            <div class="itinerario-info">
                <strong><x-identidad-admin :registro="$detalle->servicio" :nombre="$detalle->servicio?->nombre ?? 'Servicio'" /></strong>
                <span class="itinerario-profesional"><x-identidad-admin :registro="$detalle->empleado" />@if($ampliado) · {{ $detalle->duracion_minutos }} min @endif</span>
            </div>
            @if ($mostrarPrecio)<strong>L {{ $detalle->precio_acordado }}</strong>@endif
        </li>
    @endforeach
</ol>
