@extends('layouts.admin')
@section('title', ($papelera ? 'Papelera de nóminas' : 'Nóminas').' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $papelera ? 'Papelera de nóminas' : 'Nóminas' }}</h1><p>{{ $nominas->total() }} liquidaciones</p></div>
        <div class="clientes-acciones">
            @if ($papelera)
                <a class="button button-outline" href="{{ route('nominas.index') }}">Volver a nóminas</a>
            @else
                <a class="button button-outline" href="{{ route('nominas.condiciones') }}">Condiciones salariales</a>
                <a class="button button-outline" href="{{ route('nominas.periodos') }}">Períodos</a>
                <a class="button button-outline" href="{{ route('nominas.papelera') }}">Papelera</a>
                <a class="button button-primary" href="{{ route('nominas.create') }}">Generar nómina</a>
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar <input class="control" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Nombre de empleado"></label>
        <label class="field">Empleado <select class="control" name="empleado_id"><option value="">Todos</option>@foreach ($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(request('empleado_id') == $empleado->id)>{{ $empleado->nombre }}</option>@endforeach</select></label>
        <label class="field">Período <select class="control" name="periodo_nomina_id"><option value="">Todos</option>@foreach ($periodos as $periodo)<option value="{{ $periodo->id }}" @selected(request('periodo_nomina_id') == $periodo->id)>{{ $periodo->fecha_inicio->format('d/m/Y') }} – {{ $periodo->fecha_fin->format('d/m/Y') }}</option>@endforeach</select></label>
        <label class="field">Estado <select class="control" name="estado"><option value="">Todos</option>@foreach (\App\Models\Nomina::ESTADOS as $estado)<option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ ucfirst(str_replace('_',' ',$estado)) }}</option>@endforeach</select></label>
        @include('nominas.por-pagina')
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ url()->current() }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($nominas as $nomina)
            <article class="card reserva-fila">
                <div><strong>{{ $nomina->empleado->nombre }}</strong> <span class="reserva-estado">{{ ucfirst(str_replace('_',' ',$nomina->estado)) }}</span>
                    <p>{{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</p></div>
                <div class="clientes-acciones"><strong>L {{ $nomina->total_neto }}</strong>
                    @if ($papelera)
                        <form method="POST" action="{{ route('nominas.restaurar',$nomina->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                    @else <a class="button button-outline" href="{{ route('nominas.show',$nomina) }}">Ver nómina</a>@endif
                </div>
            </article>
        @empty <div class="card"><h2>No hay nóminas para mostrar</h2><p>Limpia los filtros o genera una liquidación.</p></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$nominas])
</div>
@endsection
