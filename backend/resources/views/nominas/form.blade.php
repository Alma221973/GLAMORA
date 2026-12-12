@extends('layouts.admin')
@section('title',($nomina ? 'Editar borrador' : 'Generar nómina').' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>{{ $nomina ? 'Editar borrador' : 'Generar nómina' }}</h1><a href="{{ route('nominas.index') }}">Volver a nóminas</a></div></header>
    @include('reservaciones.mensajes')
    <form class="card reserva-formulario" method="POST" action="{{ $nomina ? route('nominas.update',$nomina) : route('nominas.store') }}">
        @csrf @if ($nomina) @method('PUT') @endif
        @if ($nomina)
            <div><strong>{{ $nomina->empleado->nombre }}</strong><p>{{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</p>
                <p>Salario acordado L {{ $nomina->salario_base }} · Comisión {{ $nomina->porcentaje_comision }} %</p></div>
        @else
            <div class="reserva-filtros">
                <label class="field">Empleado <select class="control" name="empleado_id" required><option value="">Selecciona</option>
                    @foreach ($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(old('empleado_id') == $empleado->id)>{{ $empleado->nombre }}</option>@endforeach
                </select></label>
                <label class="field">Período abierto <select class="control" name="periodo_nomina_id" required><option value="">Selecciona</option>
                    @foreach ($periodos as $periodo)<option value="{{ $periodo->id }}" @selected(old('periodo_nomina_id',request('periodo_nomina_id')) == $periodo->id)>{{ $periodo->fecha_inicio->format('d/m/Y') }} – {{ $periodo->fecha_fin->format('d/m/Y') }}</option>@endforeach
                </select></label>
            </div>
            <p class="field-help">Se aplica la condición salarial vigente al inicio del período.</p>
        @endif
        <div class="reserva-filtros">
            <label class="field">Base comisionable (L) <input class="control" type="number" min="0" max="9999999999.99" step="0.01" required name="base_comisionable" value="{{ old('base_comisionable',$nomina?->base_comisionable ?? '0.00') }}"></label>
            <label class="field">Deducciones (L) <input class="control" type="number" min="0" max="9999999999.99" step="0.01" required name="deducciones" value="{{ old('deducciones',$nomina?->deducciones ?? '0.00') }}"></label>
        </div>
        <label class="field">Motivo (obligatorio si hay deducciones) <input class="control" maxlength="255" name="motivo_deduccion" value="{{ old('motivo_deduccion',$nomina?->motivo_deduccion) }}"></label>
        <button class="button button-primary">Guardar y revisar cálculo</button>
    </form>
</div>
@endsection
