<label class="field periodo-selector">{{ $etiqueta }}
    <select class="control" name="periodo_nomina_id" @required($obligatorio)>
        <option value="">{{ $obligatorio ? 'Elige un período de pago' : 'Todos los períodos' }}</option>
        @foreach ($periodos->groupBy('estado') as $grupo => $opciones)
            <optgroup label="{{ $grupo === 'abierto' ? 'Períodos abiertos' : 'Períodos cerrados' }}">
                @foreach ($opciones as $periodo)
                    <option value="{{ $periodo->id }}" @selected($seleccionado == $periodo->id)>
                        {{ $periodo->fecha_inicio->locale('es')->isoFormat('D MMM YYYY') }} – {{ $periodo->fecha_fin->locale('es')->isoFormat('D MMM YYYY') }}
                    </option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
</label>
