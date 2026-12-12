@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina servicios-pagina')
@section('title', ($papelera ? 'Papelera de servicios' : 'Servicios') . ' · GLAMORA')

@section('content')
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $papelera ? 'Papelera de servicios' : 'Servicios' }}</h1>
            <p class="clientes-conteo">{{ $servicios->total() }} {{ $servicios->total() === 1 ? 'servicio encontrado' : 'servicios encontrados' }}</p>
        </div>
        <div class="clientes-acciones">
            @if ($papelera)
                <a class="button button-outline" href="{{ route('servicios.index') }}">Volver a servicios</a>
            @else
                <a class="button button-outline" href="{{ route('servicios.catalogo') }}">Ver catálogo</a>
                @if ($administrador)
                    <a class="button button-outline" href="{{ route('servicios.papelera') }}">Papelera</a>
                    <a class="button button-primary" href="{{ route('servicios.create') }}">Nuevo servicio</a>
                @endif
            @endif
        </div>
    </header>
    @include('servicios.filtros')
    @component('servicios.resultados', compact('servicios', 'papelera'))
        <ul class="clientes-listado" role="list">
            @foreach ($servicios as $servicio)
                <li class="clientes-fila">
                    <div class="clientes-persona">
                        <span class="clientes-inicial"><x-brand-leaves /></span>
                        <div><p class="clientes-ceja">{{ $servicio->categoria }}</p><h2>{{ $servicio->nombre }}</h2></div>
                    </div>
                    <dl class="clientes-contacto">
                        <div><dt>Precio · duración</dt><dd>L {{ number_format((float) $servicio->precio, 2) }} · {{ $servicio->duracion_minutos }} min</dd></div>
                        @if ($administrador)
                            <div><dt>{{ $papelera ? 'Eliminado el' : 'Estado' }}</dt><dd>{{ $papelera ? $servicio->deleted_at->format('d/m/Y') : ucfirst($servicio->estado) }}</dd></div>
                        @endif
                    </dl>
                    <div class="clientes-acciones">
                        @if ($papelera)
                            <form method="post" action="{{ route('servicios.restaurar', $servicio) }}">
                                @csrf
                                <button class="button button-outline" type="submit" aria-label="Restaurar {{ $servicio->nombre }}">Restaurar</button>
                            </form>
                        @else
                            <a class="button button-outline" href="{{ route('servicios.show', $servicio) }}" aria-label="Ver ficha de {{ $servicio->nombre }}">Ver ficha</a>
                            @if ($administrador)
                                <a class="clientes-enlace" href="{{ route('servicios.edit', $servicio) }}" aria-label="Editar {{ $servicio->nombre }}">Editar</a>
                            @endif
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endcomponent
@endsection
