<div class="reserva-tramo" data-tramo>
        <label class="field">Servicio
            <select class="control" data-elegir required>
                <option value="">Elige un servicio</option>
                @foreach($opciones->unique('servicio_id')->sortBy('nombre')->groupBy('categoria') as $categoria => $grupo)
                    <optgroup label="{{ $categoria }}">
                        @foreach($grupo as $opcion)
                            <option data-info="{{ $opcion['minutos'] }} min · L {{ number_format($opcion['centavos']/100, 2) }}" value="{{ $opcion['servicio_id'] }}" @selected(($fila['servicio_id'] ?? null) == $opcion['servicio_id'])>{{ $opcion['nombre'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
    <label class="field"><span data-etiqueta>{{ isset($fila['nombre_cotizado']) ? 'Profesional para '.$fila['nombre_cotizado'] : 'Profesional' }}</span>
        <select class="control" data-par required data-inicial="{{ $fila['servicio_id'] ?? '' }}">
            <option value="">Selecciona</option>
            @foreach ($opciones as $opcion)
                <option data-centavos="{{ $opcion['centavos'] }}" data-minutos="{{ $opcion['minutos'] }}" value="{{ $opcion['servicio_id'] }}:{{ $opcion['empleado_id'] }}" @selected(($fila['servicio_id'] ?? null) == $opcion['servicio_id'] && ($fila['empleado_id'] ?? null) == $opcion['empleado_id'])>{{ $opcion['profesional'] }}</option>
            @endforeach
        </select>
    </label>
    <input type="hidden" name="detalles[{{ $indice }}][servicio_id]" data-servicio>
    <input type="hidden" name="detalles[{{ $indice }}][empleado_id]" data-empleado>
    <button type="button" class="button button-outline" data-quitar>Quitar servicio</button>
</div>
