@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina')
@section('title', ($papelera ? 'Papelera de empleados' : 'Empleados') . ' · GLAMORA')

@section('content')
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div>
            <p class="clientes-ceja">Equipo del salón</p>
            <h1>{{ $papelera ? 'Papelera de empleados' : 'Empleados' }}</h1>
            <p class="clientes-conteo">{{ $empleados->total() }} {{ $empleados->total() === 1 ? 'ficha encontrada' : 'fichas encontradas' }}</p>
        </div>
        @if ($administrador)
            <div class="clientes-acciones clientes-acciones-cabecera">
                @if ($papelera)
                    <a class="button clientes-nuevo" href="{{ route('empleados.index') }}">Volver a empleados</a>
                @else
                    <a class="button button-outline" href="{{ route('empleados.papelera') }}">Papelera</a>
                    <a class="button clientes-nuevo" href="{{ route('empleados.create') }}">Nuevo empleado</a>
                @endif
            </div>
        @endif
    </header>

    @include('empleados.filtros')

    @if ($empleados->isEmpty())
        <section class="card clientes-vacio">
            @if ($empleados->total() > 0)
                <h2>Esta página no tiene resultados.</h2>
                <a class="button button-outline" href="{{ $empleados->url(1) }}">Ir a la primera página</a>
            @else
                <h2>No encontramos empleados.</h2>
                <p>{{ $papelera ? 'Las fichas eliminadas aparecerán aquí.' : 'Ajusta la búsqueda o limpia los filtros para volver al directorio.' }}</p>
            @endif
        </section>
    @else
        <ul class="clientes-listado" role="list">
            @foreach ($empleados as $empleado)
                <li class="clientes-fila">
                    <div class="clientes-persona">
                        <span class="clientes-inicial" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($empleado->nombre, 0, 1)) }}</span>
                        <h2>{{ $empleado->nombre }}</h2>
                    </div>
                    <dl class="clientes-contacto">
                        <div><dt>Cargo</dt><dd>{{ $empleado->cargo }}</dd></div>
                        @if ($administrador)
                            <div><dt>{{ $papelera ? 'Eliminado el' : 'Estado laboral' }}</dt>
                                <dd>{{ $papelera ? $empleado->deleted_at->format('d/m/Y') : ucfirst($empleado->estado) }}</dd>
                            </div>
                        @endif
                    </dl>
                    <div class="clientes-acciones">
                        @if ($papelera)
                            <form method="POST" action="{{ route('empleados.restaurar', $empleado) }}">
                                @csrf
                                <button class="button button-outline" type="submit" aria-label="Restaurar a {{ $empleado->nombre }}">Restaurar</button>
                            </form>
                        @else
                            <a class="button button-outline" href="{{ route('empleados.show', $empleado) }}" aria-label="Ver ficha de {{ $empleado->nombre }}">Ver ficha <span aria-hidden="true">↗</span></a>
                            @if ($administrador)
                                <a class="clientes-enlace" href="{{ route('empleados.edit', $empleado) }}" aria-label="Editar a {{ $empleado->nombre }}">Editar</a>
                            @endif
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="clientes-pie-listado">
            <p>Mostrando {{ $empleados->firstItem() }}–{{ $empleados->lastItem() }} de {{ $empleados->total() }}</p>
            {{ $empleados->onEachSide(1)->links('clientes.paginacion', ['etiqueta' => 'Páginas de Empleados']) }}
        </div>
    @endif
@endsection
