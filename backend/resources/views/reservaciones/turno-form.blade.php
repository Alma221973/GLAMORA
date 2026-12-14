<form class="reserva-filtros" method="POST" action="{{ $turno ? route('empleados.agenda.horario.actualizar', [$empleado, $turno->id]) : route('empleados.agenda.horario', $empleado) }}">
    @csrf
    <input type="hidden" name="panel" value="turnos">
    <input type="hidden" name="turno_id" value="{{ $turno?->id }}">
    @if ($turno) @method('PUT') @endif
    <label class="field">Día <select class="control" name="dia_semana">
        @foreach ($dias as $numero => $dia)
            <option value="{{ $numero }}" @selected(($turno?->dia_semana ?? 1) === $numero)>{{ $dia }}</option>
        @endforeach
    </select></label>
    <label class="field">Inicio <input class="control" type="time" name="hora_inicio" required value="{{ substr($turno?->hora_inicio ?? '', 0, 5) }}"></label>
    <label class="field">Fin <input class="control" type="time" name="hora_fin" required value="{{ substr($turno?->hora_fin ?? '', 0, 5) }}"></label>
    <button class="button button-primary">{{ $turno ? 'Guardar turno' : 'Agregar turno' }}</button>
</form>
