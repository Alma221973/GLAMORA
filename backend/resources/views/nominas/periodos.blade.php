@extends('layouts.admin')
@section('title','Períodos de nómina · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>Períodos de nómina</h1><a href="{{ route('nominas.index') }}">Volver a nóminas</a></div>
        <a class="button button-outline" href="{{ route('nominas.periodos',request()->boolean('papelera') ? [] : ['papelera'=>1]) }}">{{ request()->boolean('papelera') ? 'Ver períodos' : 'Papelera' }}</a></header>
    @include('reservaciones.mensajes')
    @unless (request()->boolean('papelera'))
        <section class="card reserva-formulario"><h2>Abrir período</h2>
            <form class="reserva-filtros" method="POST" action="{{ route('nominas.periodos.store') }}">@csrf
                <label class="field">Fecha inicial <input class="control" type="date" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required></label>
                <label class="field">Fecha final <input class="control" type="date" name="fecha_fin" value="{{ old('fecha_fin') }}" required></label>
                <button class="button button-primary">Abrir período</button>
            </form>
        </section>
    @endunless
    <form class="card reserva-filtros reserva-pasos" method="GET">
        @if (request()->boolean('papelera'))<input type="hidden" name="papelera" value="1">@endif
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach (\App\Models\PeriodoNomina::ESTADOS as $estado)<option value="{{ $estado }}" @selected(request('estado')===$estado)>{{ ucfirst($estado) }}</option>@endforeach</select></label>
        <label class="field">Desde <input class="control" type="date" name="desde" value="{{ request('desde') }}"></label>
        <label class="field">Hasta <input class="control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
        @include('nominas.por-pagina')
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ route('nominas.periodos',request()->boolean('papelera') ? ['papelera'=>1] : []) }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($periodos as $periodo)
            <article class="card reserva-fila">
                <div><strong>{{ $periodo->fecha_inicio->format('d/m/Y') }} – {{ $periodo->fecha_fin->format('d/m/Y') }}</strong>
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
