@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina')
@section('title', 'Ficha de empleado · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="empleado-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('empleados.index') }}"><span aria-hidden="true">←</span> Empleados</a>
            <div class="clientes-identidad">
                <x-retrato :persona="$empleado" />
                <div><p class="clientes-ceja">Ficha de empleado</p><h1 id="empleado-titulo">{{ $empleado->nombre }} <small class="referencia">{{ $empleado->referencia() }}</small></h1></div>
            </div>
        </header>
        <dl class="clientes-datos">
            <div><dt>Cargo</dt><dd>{{ $empleado->cargo }}</dd></div>
            @if ($administrador)
                <div><dt>Estado laboral</dt><dd>{{ ucfirst($empleado->estado) }}</dd></div>
                <div><dt>Teléfono</dt><dd>{{ $empleado->telefono }}</dd></div>
                <div><dt>Correo de contacto</dt><dd>{{ $empleado->correo_contacto ?? 'Sin registrar' }}</dd></div>
                <div><dt>Fecha de ingreso</dt><dd>{{ $empleado->fecha_ingreso->format('d/m/Y') }}</dd></div>
                <div><dt>Acceso al sistema</dt><dd>{{ $empleado->usuario?->email ?? 'Sin usuario asociado' }}</dd></div>
            @endif
        </dl>
        @if ($administrador)
            <div class="clientes-acciones">
                @can('administrar', \App\Models\Reservacion::class)
                    <a class="button button-outline" href="{{ route('empleados.agenda.show', $empleado) }}">Gestionar agenda</a>
                @endcan
                @can('access-admin')
                    <a class="button button-outline" href="{{ route('nominas.index', ['empleado_id' => $empleado->id]) }}">Ver nóminas</a>
                @endcan
            </div>
            <div class="clientes-acciones empleado-acciones-ficha">
                <a class="button button-primary" href="{{ route('empleados.edit', $empleado) }}">Editar empleado</a>
                <form method="POST" action="{{ route('empleados.destroy', $empleado) }}" onsubmit="return confirm('¿Eliminar esta ficha del directorio?')">
                    @csrf @method('DELETE')
                    <button class="button button-outline ficha-eliminar">Eliminar empleado</button>
                </form>
            </div>
            @can('access-admin')
                <section class="ficha-salario">
                    <h2>Condición salarial actual</h2>
                    @if ($condicion)
                        <p>Se aplica a los períodos que comienzan a partir del {{ $condicion->vigente_desde->format('d/m/Y') }}.</p>
                        <dl>
                            <div><dt>Salario por período</dt><dd>L {{ $condicion->salario_por_periodo }}</dd></div>
                            <div><dt>Comisión</dt><dd>{{ $condicion->porcentaje_comision }} %</dd></div>
                        </dl>
                    @else
                        <p>No hay una condición salarial vigente para esta ficha.</p>
                    @endif
                    <a class="clientes-volver" href="{{ route('nominas.condiciones', ['empleado_id' => $empleado->id]) }}">Ver historial salarial</a>
                </section>
            @endcan
        @endif
    </section>
@endsection
