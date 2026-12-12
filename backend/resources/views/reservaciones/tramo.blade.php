<div class="reserva-tramo" data-tramo>
    <label class="field">{{ isset($fila['nombre_cotizado']) ? 'Profesional para '.$fila['nombre_cotizado'] : 'Servicio y profesional' }}
        <select class="control" data-par required>
            <option value="">Selecciona</option>
            @foreach ($opciones as $opcion)
                @continue(isset($fila['nombre_cotizado']) && $fila['servicio_id'] !== $opcion['servicio_id'])
                <option value="{{ $opcion['servicio_id'] }}:{{ $opcion['empleado_id'] }}" @selected(($fila['servicio_id'] ?? null) == $opcion['servicio_id'] && ($fila['empleado_id'] ?? null) == $opcion['empleado_id'])>{{ $opcion['texto'] }}</option>
            @endforeach
        </select>
    </label>
    <input type="hidden" name="detalles[{{ $indice }}][servicio_id]" data-servicio>
    <input type="hidden" name="detalles[{{ $indice }}][empleado_id]" data-empleado>
    <button type="button" class="button button-outline" data-quitar>Quitar servicio</button>
</div>
