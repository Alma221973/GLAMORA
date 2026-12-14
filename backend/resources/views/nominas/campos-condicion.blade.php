<label class="field">Se aplica desde <input class="control" type="date" name="vigente_desde" required value="{{ old('vigente_desde') }}" @if ($registro) min="{{ $registro->vigente_desde->addDay()->toDateString() }}" @endif></label>
<label class="field">Salario por período (L) <input class="control" type="number" name="salario_por_periodo" required min="0" max="9999999999.99" step="0.01" value="{{ old('salario_por_periodo',$registro?->salario_por_periodo) }}"></label>
<label class="field">Comisión (%) <input class="control" type="number" name="porcentaje_comision" required min="0" max="100" step="0.01" value="{{ old('porcentaje_comision',$registro?->porcentaje_comision ?? '0.00') }}"></label>
<button class="button button-primary">Guardar vigencia</button>
