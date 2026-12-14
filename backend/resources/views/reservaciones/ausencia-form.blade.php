<form class="reserva-filtros" method="POST" action="{{ $bloqueo ? route('empleados.agenda.ausencia.actualizar', [$empleado, $bloqueo->id]) : route('empleados.agenda.ausencia', $empleado) }}">
    @csrf
    <input type="hidden" name="panel" value="ausencias">
    @if ($bloqueo) @method('PUT') @endif
    @php($zona = \App\Models\Reservacion::ZONA_HORARIA)
    <label class="field">Inicio <input class="control" type="datetime-local" name="inicio" required value="{{ $bloqueo?->inicio_at->setTimezone($zona)->format('Y-m-d\TH:i') }}"></label>
    <label class="field">Fin <input class="control" type="datetime-local" name="fin" required value="{{ $bloqueo?->fin_at->setTimezone($zona)->format('Y-m-d\TH:i') }}"></label>
    <label class="field">Motivo (opcional) <input class="control" name="motivo" maxlength="160" value="{{ $bloqueo?->motivo }}"></label>
    <button class="button button-primary">{{ $bloqueo ? 'Guardar ausencia' : 'Agregar ausencia' }}</button>
</form>
