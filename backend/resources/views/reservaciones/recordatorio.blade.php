@if ($proxima)
    @php
        $fecha = $proxima->inicio_at->timezone('America/Tegucigalpa')->locale('es');
        $dia = $fecha->isToday() ? 'Hoy' : ($fecha->isTomorrow() ? 'Mañana' : $fecha->translatedFormat('l d \d\e F'));
    @endphp
    <a class="proxima-cita" href="{{ route('reservaciones.mias.show', $proxima) }}">
        <span class="cuenta-icono"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 2v6m10-6v6M3 10h18m-13 5 3 3 5-5"/></svg></span>
        <span>Tu próxima cita · {{ $proxima->estado === 'confirmada' ? 'Confirmada' : 'Pendiente de confirmación' }}
            <strong>{{ ucfirst($dia) }} · {{ $fecha->format('H:i') }}</strong>
        </span>
        <span>Ver cita →</span>
    </a>
@endif
