@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina')

@section('title', ($papelera ? 'Papelera de clientes' : 'Clientes') . ' · GLAMORA')

@section('content')
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div>
            <p class="clientes-ceja">Gestión del salón</p>
            <h1>{{ $papelera ? 'Papelera de clientes' : 'Clientes' }}</h1>
            <p class="clientes-conteo">{{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente encontrado' : 'clientes encontrados' }}</p>
        </div>
        <div class="clientes-acciones clientes-acciones-cabecera">
            @if ($papelera)
                <a class="button clientes-nuevo" href="{{ route('clientes.index') }}">Volver a clientes</a>
            @else
                @can('viewTrash', \App\Models\Cliente::class)
                    <a class="button button-outline" href="{{ route('clientes.papelera') }}">Papelera</a>
                @endcan
                @can('create', \App\Models\Cliente::class)
                    <a class="button clientes-nuevo" href="{{ route('clientes.create') }}"><span aria-hidden="true">+</span> Nuevo cliente</a>
                @endcan
            @endif
        </div>
    </header>
    @include('clientes.filtros')
    @if ($clientes->isEmpty())
        <div class="card clientes-vacio">
            @if ($clientes->total() > 0)
                <h2>Esta página no tiene resultados.</h2>
                <a class="button button-outline" href="{{ $clientes->url(1) }}">Ir a la primera página</a>
            @elseif (isset($criterios['q']) || isset($criterios['fecha_desde']) || isset($criterios['fecha_hasta']))
                <h2>No encontramos coincidencias.</h2>
                <p>Prueba otra búsqueda o ajusta el rango de registro.</p>
            @elseif ($papelera)
                <h2>La papelera está vacía.</h2>
                <p>Aquí aparecerán las fichas que retires del directorio.</p>
            @else
                <h2>Aún no hay clientes registrados.</h2>
                <p>Usa «Nuevo cliente» para guardar la primera ficha del salón.</p>
            @endif
        </div>
    @else
        <ul class="clientes-listado" role="list">
            @foreach ($clientes as $cliente)
                <li class="clientes-fila">
                    <div class="clientes-persona">
                        <span class="clientes-inicial" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($cliente->nombre, 0, 1)) }}</span>
                        <h2>{{ $cliente->nombre }}</h2>
                    </div>
                    <dl class="clientes-contacto">
                        <div><dt>Teléfono</dt><dd>{{ $cliente->telefono ?: 'Sin registrar' }}</dd></div>
                        <div><dt>Correo</dt><dd>{{ $cliente->correo_contacto ?: 'Sin registrar' }}</dd></div>
                        @if ($papelera)
                            <div><dt>Eliminado el</dt><dd>{{ $cliente->deleted_at->format('d/m/Y') }}</dd></div>
                        @endif
                    </dl>
                    <div class="clientes-acciones">
                        @if ($papelera)
                            <form method="POST" action="{{ route('clientes.restaurar', $cliente) }}">
                                @csrf
                                <button class="button button-outline" type="submit" aria-label="Restaurar a {{ $cliente->nombre }}">Restaurar</button>
                            </form>
                        @else
                            <a class="button button-outline" href="{{ route('clientes.show', $cliente) }}" aria-label="Ver ficha de {{ $cliente->nombre }}">Ver ficha <span aria-hidden="true">↗</span></a>
                            @can('update', $cliente)
                                <a class="clientes-enlace" href="{{ route('clientes.edit', $cliente) }}" aria-label="Editar a {{ $cliente->nombre }}">Editar</a>
                            @endcan
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="clientes-pie-listado">
            <p>Mostrando {{ $clientes->firstItem() }}–{{ $clientes->lastItem() }} de {{ $clientes->total() }}</p>
            {{ $clientes->onEachSide(1)->links('clientes.paginacion') }}
        </div>
    @endif
@endsection
