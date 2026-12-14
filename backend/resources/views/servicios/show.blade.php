@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina servicios-pagina')
@section('title', 'Ficha de servicio · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="servicio-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('servicios.index') }}">← Servicios</a>
            <p class="clientes-ceja">{{ $servicio->categoria }}</p>
            <h1 id="servicio-titulo">{{ $servicio->nombre }} <small class="referencia">{{ $servicio->referencia() }}</small></h1>
        </header>
        <dl class="clientes-datos">
            <div><dt>Precio</dt><dd>L {{ number_format((float) $servicio->precio, 2) }}</dd></div>
            <div><dt>Duración</dt><dd>{{ $servicio->duracion_minutos }} min</dd></div>
            @if ($administrador)
                <div><dt>Descripción</dt><dd class="servicio-descripcion">{{ $servicio->descripcion }}</dd></div>
                <div><dt>Estado</dt><dd>{{ ucfirst($servicio->estado) }}</dd></div>
            @endif
        </dl>
        @if ($administrador)
            @if ($servicio->imagen_ruta)
                @include('servicios.imagen')
            @endif
            <div class="clientes-acciones servicio-acciones-ficha">
                <a class="button button-primary" href="{{ route('servicios.edit', $servicio) }}">Editar servicio</a>
                <form method="POST" action="{{ route('servicios.destroy', $servicio) }}" onsubmit="return confirm('¿Eliminar esta ficha del directorio?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="button button-outline ficha-eliminar">Eliminar servicio</button>
                </form>
            </div>
        @endif
    </section>
@endsection
