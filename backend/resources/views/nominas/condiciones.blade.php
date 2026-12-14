@extends('layouts.admin')
@section('title', 'Condiciones salariales · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera">
        <div><p class="clientes-ceja">Nóminas</p><h1>Condiciones salariales</h1>
            <a class="clientes-volver" href="{{ route('nominas.index') }}">← Volver a nóminas</a>
        </div>
    </header>
    @include('reservaciones.mensajes')
    @if (session('exito'))
        <p class="notice" role="status">{{ session('exito') }}</p>
    @endif

    <section class="card salario-buscador">
        <h2>Buscar empleado</h2>
        <form class="clientes-acciones" method="GET" action="{{ route('nominas.condiciones') }}">
            <label class="field">Código, nombre o apellido
                <input class="control" type="search" name="q" value="{{ $texto }}" maxlength="100" required placeholder="Ej. EMP-0016 o Lara">
            </label>
            <x-acciones-filtros :limpiar="route('nominas.condiciones')" />
        </form>
        @if ($texto !== '')
            <div class="salario-resultados">
                @forelse ($resultados->take(20) as $persona)
                    <a href="{{ route('nominas.condiciones', ['empleado_id' => $persona->id]) }}"><x-identidad-admin :registro="$persona" /></a>
                @empty
                    <p>No encontramos empleados. Prueba con otro nombre o código.</p>
                @endforelse
            </div>
            @if ($resultados->count() > 20)<p class="field-help">Hay más coincidencias. Añade el apellido o busca por código.</p>@endif
        @endif
    </section>

    <section class="card reserva-formulario" aria-labelledby="salario-titulo">
        <header>
            <h2 id="salario-titulo">{{ $condiciones->total() ? 'Registrar cambio salarial' : 'Registrar condición salarial' }}</h2>
            @if ($empleado)
                <x-identidad-admin :registro="$empleado" />
                @if ($actual)<p class="field-help">Aplica desde {{ $actual->vigente_desde->format('d/m/Y') }} · L {{ $actual->salario_por_periodo }} por período · {{ $actual->porcentaje_comision }} % de comisión</p>@endif
            @else
                <p class="field-help">Busca y selecciona un empleado para habilitar el formulario.</p>
            @endif
        </header>
        @if ($empleado)
        <form method="POST" action="{{ route('nominas.condiciones.store') }}">
            @csrf
            @if ($empleado)<input type="hidden" name="empleado_id" value="{{ $empleado->id }}">@endif
            <fieldset class="salario-campos" @disabled(!$empleado)>
                <legend class="sr-only">Importes de la condición salarial</legend>
                <label class="field">Se aplica desde <input class="control" type="date" name="vigente_desde" required value="{{ $empleado ? old('vigente_desde') : '' }}"></label>
                <label class="field">Salario por período (L) <input class="control" type="number" name="salario_por_periodo" min="0" step="0.01" required value="{{ $empleado ? old('salario_por_periodo', $actual?->salario_por_periodo) : '' }}"></label>
                <label class="field">Comisión (%) <input class="control" type="number" name="porcentaje_comision" min="0" max="100" step="0.01" required value="{{ $empleado ? old('porcentaje_comision', $actual?->porcentaje_comision) : '' }}"></label>
                <button class="button button-primary">Guardar condición</button>
            </fieldset>
        </form>
        @endif
        <p class="field-help">La nómina toma la condición que aplica en la fecha de inicio del período.</p>
    </section>

    @if ($empleado)
        <details class="card salario-desplegable" @if($condiciones->currentPage() > 1 || $errors->any()) open @endif>
            <summary>Historial salarial · {{ $condiciones->total() }}</summary>
            <div class="reserva-lista">
            @forelse ($condiciones as $condicion)
                <article class="card reserva-formulario">
                    <div class="reserva-fila">
                        <div><strong>Desde {{ $condicion->vigente_desde->format('d/m/Y') }}</strong>
                            <p>L {{ $condicion->salario_por_periodo }} por período · {{ $condicion->porcentaje_comision }} % de comisión</p>
                        </div>
                        <span class="reserva-estado">{{ $condicion->esFutura() ? 'Programada' : ($actual?->is($condicion) ? 'Actual' : 'Anterior') }}</span>
                    </div>
                </article>
            @empty
                <p class="card">Este empleado todavía no tiene condiciones salariales registradas.</p>
            @endforelse
            </div>
            @include('comercio.paginacion', ['paginas' => $condiciones])
        </details>
    @endif
</div>
@endsection
