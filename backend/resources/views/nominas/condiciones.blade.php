@extends('layouts.admin')
@section('title','Condiciones salariales · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>Condiciones salariales</h1><a href="{{ route('nominas.index') }}">Volver a nóminas</a></div>
        <a class="button button-outline" href="{{ route('nominas.condiciones',request()->boolean('papelera') ? [] : ['papelera'=>1]) }}">{{ request()->boolean('papelera') ? 'Ver vigencias' : 'Papelera' }}</a></header>
    @include('reservaciones.mensajes')
    @unless (request()->boolean('papelera'))
        <section class="card reserva-formulario">
            <h2>Registrar vigencia</h2>
            <form class="reserva-filtros" method="POST" action="{{ route('nominas.condiciones.store') }}">
                @csrf
                <label class="field">Empleado <select class="control" name="empleado_id" required><option value="">Selecciona</option>@foreach ($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(old('empleado_id', request('empleado_id')) == $empleado->id)>{{ $empleado->nombre }}</option>@endforeach</select></label>
                @include('nominas.campos-condicion',['registro'=>null])
            </form>
        </section>
    @endunless
    <form class="card reserva-filtros reserva-pasos" method="GET">
        @if (request()->boolean('papelera'))<input type="hidden" name="papelera" value="1">@endif
        <label class="field">Buscar empleado <input class="control" name="q" maxlength="100" value="{{ request('q') }}"></label>
        <label class="field">Empleado <select class="control" name="empleado_id"><option value="">Todos</option>@foreach ($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(request('empleado_id') == $empleado->id)>{{ $empleado->nombre }}</option>@endforeach</select></label>
        @include('nominas.por-pagina')
        <div class="clientes-acciones"><button class="button button-primary">Aplicar</button><a class="button button-outline" href="{{ route('nominas.condiciones',request()->boolean('papelera') ? ['papelera'=>1] : []) }}">Limpiar</a></div>
    </form>
    <div class="reserva-lista">
        @forelse ($condiciones as $condicion)
            <article class="card">
                <div class="reserva-fila"><div><strong>{{ $condicion->empleado->nombre }}</strong><p>Desde {{ $condicion->vigente_desde->format('d/m/Y') }} · L {{ $condicion->salario_por_periodo }} · {{ $condicion->porcentaje_comision }} %</p></div>
                    @if ($condicion->trashed())
                        <form method="POST" action="{{ route('nominas.condiciones.restaurar',$condicion->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                    @elseif ($condicion->vigente_desde->toDateString() > today('America/Tegucigalpa')->toDateString())
                        <form method="POST" action="{{ route('nominas.condiciones.destroy',$condicion) }}" onsubmit="return confirm('¿Archivar esta vigencia futura?')">@csrf @method('DELETE')<button class="button button-outline">Archivar</button></form>
                    @endif
                </div>
                @unless ($condicion->trashed())
                    <details><summary>Crear nueva vigencia para {{ $condicion->empleado->nombre }}</summary>
                        <form class="reserva-filtros" method="POST" action="{{ route('nominas.condiciones.vigencia',$condicion) }}">@csrf
                            @include('nominas.campos-condicion',['registro'=>$condicion])
                        </form>
                    </details>
                @endunless
            </article>
        @empty <div class="card"><h2>No hay condiciones para mostrar</h2></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$condiciones])
</div>
@endsection
