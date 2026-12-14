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
                <a class="button button-outline" href="{{ route('nominas.condiciones', request()->only('empleado_id')) }}">Condiciones salariales</a>
                <a class="button button-outline" href="{{ route('nominas.periodos') }}">Períodos de pago</a>
                <a class="button button-primary" href="{{ route('nominas.create', request()->only('empleado_id', 'periodo_nomina_id')) }}">Generar nómina</a>
            @endif
        </div>
    </header>
    @include('reservaciones.mensajes')
    @unless ($papelera)
        <section class="nomina-pendientes" aria-label="Trabajo pendiente">
            @foreach (['borrador' => 'En revisión', 'aprobada' => 'Por resolver'] as $estado => $titulo)
                <a class="card" href="{{ route('nominas.index', array_merge(request()->only('empleado_id', 'q', 'periodo_nomina_id'), ['estado' => $estado])) }}">
                    <strong>{{ $pendientes->get($estado, 0) }}</strong>
                    <span>{{ $titulo }}</span>
                    <small>{{ $estado === 'borrador' ? 'Revisar cálculo y aprobar' : 'Registrar el pago o cerrar sin saldo' }}</small>
                </a>
            @endforeach
        </section>
    @endunless
    <form class="card reserva-filtros nomina-filtros" method="GET">
        @if (request()->filled('periodo_nomina_id'))
            <input type="hidden" name="periodo_nomina_id" value="{{ request('periodo_nomina_id') }}">
            <p class="field-help nomina-filtro-contexto">Vista del período seleccionado · <a href="{{ url()->current() }}">Ver todos los períodos</a></p>
        @endif
        <div class="nomina-busqueda">
        <label class="field">Buscar empleado
            <input class="control" type="search" name="q" maxlength="100" placeholder="Código, nombre o apellido" value="{{ request('q') }}">
        </label>
        <div class="clientes-acciones"><x-acciones-filtros :limpiar="url()->current()" /></div>
        </div>
        <label class="field">Seleccionar empleado
            <select class="control" name="empleado_id">
                <option value="">Todo el personal</option>
                @foreach ($empleados as $empleado)
                    <option value="{{ $empleado->id }}" @selected(request('empleado_id') == $empleado->id)>{{ $empleado->referencia() }} · {{ $empleado->nombre }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Estado de la nómina
            <select class="control" name="estado">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\Nomina::ETIQUETAS as $estado => $etiqueta)
                    @if ($estado !== 'sin_saldo')
                        <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $etiqueta }}</option>
                    @endif
                @endforeach
            </select>
        </label>
    </form>
    <div class="reserva-lista">
        @forelse ($nominas as $nomina)
            <article class="card reserva-fila">
                <div><strong><x-identidad-admin :registro="$nomina->empleado" /></strong> <span class="reserva-estado">{{ $nomina->estado === 'aprobada' && $nomina->total_neto === '0.00' ? 'Por cerrar sin saldo' : \App\Models\Nomina::ETIQUETAS[$nomina->estado] }}</span>
                    <p>{{ $nomina->periodo->fecha_inicio->format('d/m/Y') }} – {{ $nomina->periodo->fecha_fin->format('d/m/Y') }}</p></div>
                <div class="clientes-acciones"><strong>L {{ $nomina->total_neto }}</strong>
                    @if ($papelera)
                        <form method="POST" action="{{ route('nominas.restaurar',$nomina->id) }}">@csrf<button class="button button-outline">Restaurar</button></form>
                    @else <a class="button button-outline" href="{{ route('nominas.show',$nomina) }}">{{ match ($nomina->estado) { 'borrador' => 'Revisar cálculo', 'aprobada' => 'Ver liquidación', default => 'Ver nómina' } }}</a>@endif
                </div>
            </article>
        @empty <div class="card"><h2>No hay nóminas para mostrar</h2><p>Limpia los filtros o genera una liquidación.</p></div>@endforelse
    </div>
    @include('comercio.paginacion',['paginas'=>$nominas])
</div>
@endsection
