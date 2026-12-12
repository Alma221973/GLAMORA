@extends('layouts.admin')
@section('title','Fidelidad · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div><h1>Fidelidad</h1><p>{{ $registros->total() }} resultados</p></div>
        <nav class="clientes-acciones" aria-label="Historial de fidelidad">
            @foreach (['movimientos'=>'Puntos','cumpleanos'=>'Cumpleaños','valoraciones'=>'Valoraciones'] as $grupo=>$titulo)
                <a class="button {{ $seccion===$grupo ? 'button-primary' : 'button-outline' }}" href="{{ route('fidelidad.historial',$grupo) }}" @if ($seccion===$grupo) aria-current="page" @endif>{{ $titulo }}</a>
            @endforeach
        </nav>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar por cliente <input class="control" name="q" maxlength="100" value="{{ request('q') }}"></label>
        <label class="field">{{ $seccion==='movimientos' ? 'Tipo' : 'Estado' }} <select class="control" name="filtro"><option value="">Todos</option>
            @foreach ($filtros as $filtro)<option value="{{ $filtro }}" @selected(request('filtro')===$filtro)>{{ ucfirst(str_replace('_',' ',$filtro)) }}</option>@endforeach
        </select></label>
        @if ($seccion==='valoraciones')
            <label class="field">Número del servicio <input class="control" type="number" min="1" name="servicio_id" value="{{ request('servicio_id') }}"></label>
        @endif
        <label class="field">Desde <input class="control" type="date" name="desde" value="{{ request('desde') }}"></label>
        <label class="field">Hasta <input class="control" type="date" name="hasta" value="{{ request('hasta') }}"></label>
        @include('nominas.por-pagina')
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a href="{{ url()->current() }}" class="button button-outline">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($registros as $registro)
            <article class="card reserva-formulario">
                <strong>{{ ($seccion==='valoraciones' ? $registro->reservacion?->cliente : $registro->cliente)?->nombre }}</strong>
                @if ($seccion==='valoraciones')
                    <p>{{ $registro->servicio?->nombre }} · {{ $registro->estrellas }} de 5 · {{ ucfirst($registro->estado) }}</p>
                    @if ($registro->comentario)<p>{{ $registro->comentario }}</p>@endif
                    @if ($registro->motivo_moderacion)<p>Motivo actual: {{ $registro->motivo_moderacion }}</p>@endif
                    <details><summary>Moderar valoración</summary>
                        <form class="reserva-filtros" method="POST" action="{{ route('fidelidad.moderar',$registro) }}">@csrf @method('PATCH')
                            <label class="field">Decisión <select class="control" name="estado"><option value="publicada">Publicar</option><option value="oculta">Ocultar</option></select></label>
                            <label class="field">Motivo si se oculta <input class="control" name="motivo_moderacion" maxlength="255"></label>
                            <button class="button button-outline">Guardar</button>
                        </form>
                    </details>
                @else
                    <p>{{ $seccion==='movimientos' ? ucfirst(str_replace('_',' ',$registro->tipo)).' · '.$registro->puntos.' puntos' : $registro->anio.' · '.ucfirst($registro->estado) }}
                        · Venta #{{ $registro->venta_id }}</p>
                    @if ($registro->beneficio_nombre)<p>{{ $registro->beneficio_nombre }}</p>@endif
                @endif
            </article>
        @empty <div class="card"><p>No hay resultados para los criterios seleccionados.</p></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$registros])
</div>
@endsection
