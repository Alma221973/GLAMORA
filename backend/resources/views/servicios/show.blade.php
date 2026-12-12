@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina servicios-pagina')
@section('title', 'Ficha de servicio · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="servicio-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('servicios.index') }}">← Servicios</a>
            <p class="clientes-ceja">{{ $servicio->categoria }}</p>
            <h1 id="servicio-titulo">{{ $servicio->nombre }}</h1>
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
            </div>
            <details class="clientes-eliminar">
                <summary>Enviar a la papelera</summary>
                <p>El servicio dejará de aparecer en el catálogo. Puedes restaurarlo después.</p>
                <form method="post" action="{{ route('servicios.destroy', $servicio) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button button-outline" type="submit">Confirmar eliminación</button>
                </form>
            </details>
        @endif
    </section>
@endsection
