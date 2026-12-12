@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina')

@section('title', 'Ficha de cliente · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="cliente-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('clientes.index') }}"><span aria-hidden="true">←</span> Clientes</a>
            <div class="clientes-identidad">
                <span class="clientes-inicial" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($cliente->nombre, 0, 1)) }}</span>
                <div>
                    <p class="clientes-ceja">Ficha de cliente</p>
                    <h1 id="cliente-titulo">{{ $cliente->nombre }}</h1>
                </div>
            </div>
        </header>
        <dl class="clientes-datos">
            <div><dt>Teléfono</dt><dd>{{ $cliente->telefono ?? 'Sin registrar' }}</dd></div>
            <div><dt>Correo de contacto</dt><dd>{{ $cliente->correo_contacto ?? 'Sin registrar' }}</dd></div>
            <div><dt>Cumpleaños</dt><dd>{{ $cliente->fecha_nacimiento?->format('d/m/Y') ?? 'Sin registrar' }}</dd></div>
        </dl>
        <div class="clientes-acciones">
            @can('update', $cliente)
                <a class="button button-primary" href="{{ route('clientes.edit', $cliente) }}">Editar cliente</a>
            @endcan
            @can('create', \App\Models\Cliente::class)
                <a class="button button-outline" href="{{ route('clientes.create') }}">Nuevo cliente</a>
            @endcan
        </div>
        @can('operar', \App\Models\Reservacion::class)
            @if (! $cliente->user_id)
                <details class="clientes-eliminar">
                    <summary>Vincular cuenta para reservas en línea</summary>
                    @include('reservaciones.mensajes')
                    <form class="reserva-formulario" method="POST" action="{{ route('reservaciones.vincular-cliente', $cliente) }}">
                        @csrf @method('PATCH')
                        <label class="field">Correo de la cuenta <input class="control" name="correo" type="email" maxlength="254" required value="{{ old('correo', $cliente->correo_contacto) }}"></label>
                        <label><input type="checkbox" name="titularidad_confirmada" value="1" required> Verifiqué la titularidad de la ficha y de la cuenta.</label>
                        <button class="button button-outline">Vincular cuenta</button>
                    </form>
                </details>
            @endif
        @endcan
        @can('delete', $cliente)
            <details class="clientes-eliminar">
                <summary>Eliminar cliente</summary>
                <p>La ficha dejará de aparecer en el listado. Se conservará en la base de datos.</p>
                <form method="POST" action="{{ route('clientes.destroy', $cliente) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button button-outline">Confirmar eliminación</button>
                </form>
            </details>
        @endcan
    </section>
@endsection
