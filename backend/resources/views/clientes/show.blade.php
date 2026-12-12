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
