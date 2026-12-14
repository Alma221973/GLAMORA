@extends('layouts.admin')
@section('title','Períodos de nómina · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>Períodos de nómina</h1><a class="clientes-volver" href="{{ route('nominas.index') }}"><span aria-hidden="true">←</span> Volver a nóminas</a></div>
    </header>
    @include('reservaciones.mensajes')
    @unless (request()->boolean('papelera'))
        <nav class="acceso-tabs" aria-label="Vistas de períodos">
            <a href="{{ route('nominas.periodos') }}" @if(request('estado') !== 'cerrado') aria-current="page" @endif>Períodos abiertos</a>
            <a href="{{ route('nominas.periodos', ['estado'=>'cerrado']) }}" @if(request('estado') === 'cerrado') aria-current="page" @endif>Historial de períodos</a>
        </nav>
        @if (request('estado') !== 'cerrado')
        <section class="card reserva-formulario">
            <h2>Abrir período</h2>
            <form class="reserva-filtros" method="POST" action="{{ route('nominas.periodos.store') }}">@csrf
                <label class="field">Fecha inicial <input class="control" type="date" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required></label>
                <label class="field">Fecha final <input class="control" type="date" name="fecha_fin" value="{{ old('fecha_fin') }}" required></label>
                <button class="button button-primary">Abrir período</button>
            </form>
        </section>
        @endif
    @endunless
    <div class="reserva-lista">
        @forelse ($periodos as $periodo)
            <article class="card reserva-fila">
                <div><strong>{{ $periodo->fecha_inicio->locale('es')->isoFormat('D MMM YYYY') }} – {{ $periodo->fecha_fin->locale('es')->isoFormat('D MMM YYYY') }}</strong>
                    <span class="reserva-estado">{{ ucfirst($periodo->estado) }}</span><p>{{ $periodo->nominas_count }} liquidaciones</p></div>
                <div class="clientes-acciones">
                    @if ($periodo->trashed())
                        <form method="POST" action="{{ route('nominas.periodos.restaurar',$periodo->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                    @else
                        <a class="button button-outline" href="{{ route('nominas.index',['periodo_nomina_id'=>$periodo->id]) }}">Ver nóminas</a>
                        @if ($periodo->estado==='abierto')
                            <a class="button button-outline" href="{{ route('nominas.create',['periodo_nomina_id'=>$periodo->id]) }}">Generar nómina</a>
                            @if ($periodo->nominas_count)
                                <form method="POST" action="{{ route('nominas.periodos.cerrar',$periodo) }}" onsubmit="return confirm('¿Cerrar este período de nómina?')">@csrf<button class="button button-primary">Cerrar período</button></form>
                            @else
                                <form method="POST" action="{{ route('nominas.periodos.destroy',$periodo) }}" onsubmit="return confirm('¿Archivar este período vacío?')">@csrf @method('DELETE')<button class="button button-outline">Archivar</button></form>
                            @endif
                        @endif
                    @endif
                </div>
            </article>
        @empty <div class="card"><h2>No hay períodos para mostrar</h2></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$periodos])
</div>
@endsection
