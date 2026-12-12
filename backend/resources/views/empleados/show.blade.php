@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina')
@section('title', 'Ficha de empleado · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="empleado-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('empleados.index') }}"><span aria-hidden="true">←</span> Empleados</a>
            <div class="clientes-identidad">
                <span class="clientes-inicial" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($empleado->nombre, 0, 1)) }}</span>
                <div><p class="clientes-ceja">Ficha de empleado</p><h1 id="empleado-titulo">{{ $empleado->nombre }}</h1></div>
            </div>
        </header>
        <dl class="clientes-datos">
            <div><dt>Cargo</dt><dd>{{ $empleado->cargo }}</dd></div>
            @if ($administrador)
                <div><dt>Estado laboral</dt><dd>{{ ucfirst($empleado->estado) }}</dd></div>
                <div><dt>Teléfono</dt><dd>{{ $empleado->telefono }}</dd></div>
                <div><dt>Correo de contacto</dt><dd>{{ $empleado->correo_contacto ?? 'Sin registrar' }}</dd></div>
                <div><dt>Fecha de ingreso</dt><dd>{{ $empleado->fecha_ingreso->format('d/m/Y') }}</dd></div>
                <div><dt>Cuenta</dt><dd>{{ $empleado->usuario?->email ?? 'Sin cuenta vinculada' }}</dd></div>
            @endif
        </dl>
        @if ($administrador)
            <div class="clientes-acciones">
                <a class="button button-primary" href="{{ route('empleados.edit', $empleado) }}">Editar empleado</a>
                <a class="button button-outline" href="{{ route('empleados.agenda.show', $empleado) }}">Gestionar agenda</a>
            </div>
            <details class="clientes-eliminar">
                <summary>Enviar a la papelera</summary>
                <p>La ficha saldrá del directorio. Podrás restaurarla con el mismo estado laboral.</p>
                <form method="POST" action="{{ route('empleados.destroy', $empleado) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button button-outline">Confirmar eliminación</button>
                </form>
            </details>
        @endif
    </section>
@endsection
