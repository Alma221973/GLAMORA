@extends('layouts.admin')
@section('title','Fidelidad · GLAMORA')
@section('content')
@php
    $tipos = ['acreditacion' => 'Puntos ganados', 'canje' => 'Canje', 'reversion_acreditacion' => 'Acreditación revertida', 'reversion_canje' => 'Canje revertido'];
    $secciones = [
        'movimientos' => ['Puntos', 'Consulta los puntos que cada cliente ganó, canjeó o recuperó.'],
        'cumpleanos' => ['Cumpleaños', 'Consulta las cortesías de cumpleaños registradas y la venta asociada.'],
        'valoraciones' => ['Valoraciones', 'Revisa las opiniones de clientes que recibieron un servicio.'],
    ];
    $estados = ['pendiente' => 'En revisión', 'publicada' => 'Visible en catálogo', 'oculta' => 'Oculta del catálogo', 'usado' => 'Utilizado', 'anulado' => 'Anulado'];
@endphp
<div class="clientes-pagina">
    <header class="clientes-cabecera">
        <div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div>
            <p class="clientes-ceja">Fidelidad</p>
            <h1>{{ $secciones[$seccion][0] }}</h1>
            <p>{{ $secciones[$seccion][1] }}</p>
        </div>
    </header>
    <nav class="acceso-tabs" aria-label="Fidelidad">
        @foreach ($secciones as $grupo => [$titulo])
            <a href="{{ route('fidelidad.historial', $grupo) }}" @if ($seccion === $grupo) aria-current="page" @endif>{{ $titulo }}</a>
        @endforeach
    </nav>
    @include('reservaciones.mensajes')
    @if (session('exito'))<p class="notice" role="status">{{ session('exito') }}</p>@endif
    <form class="card reserva-filtros" method="GET">
        <label class="field">Buscar por cliente <input class="control" name="q" maxlength="100" placeholder="Nombre del cliente" value="{{ request('q') }}"></label>
        <label class="field">{{ $seccion==='movimientos' ? 'Tipo' : 'Estado' }} <select class="control" name="filtro"><option value="">Todos</option>
            @foreach ($filtros as $filtro)<option value="{{ $filtro }}" @selected(request('filtro')===$filtro)>{{ $tipos[$filtro] ?? $estados[$filtro] ?? ucfirst($filtro) }}</option>@endforeach
        </select></label>
        @if ($seccion==='valoraciones')
            <label class="field">Servicio
                <select class="control" name="servicio_id">
                    <option value="">Todos los servicios</option>
                    @foreach ($servicios as $servicio)
                        <option value="{{ $servicio->id }}" @selected(request('servicio_id') == $servicio->id)>{{ $servicio->nombre }} · {{ $servicio->categoria }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <label class="field">Fecha del registro <input class="control" type="date" name="fecha" value="{{ request('fecha') }}"></label>
        @include('nominas.por-pagina')
        <div class="clientes-acciones"><x-acciones-filtros :limpiar="url()->current()" /></div>
    </form>
    <section class="fidelidad-registros" aria-label="Resultados">
        <p class="field-help">{{ $registros->total() }} {{ $registros->total() === 1 ? 'registro' : 'registros' }}</p>
        @forelse ($registros as $registro)
            <article class="card fidelidad-registro">
                <header>
                    <div>
                        <time>{{ $registro->created_at?->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }}</time>
                        <h2><x-identidad-admin :registro="$seccion === 'valoraciones' ? $registro->reservacion?->cliente : $registro->cliente" :nombre="($seccion === 'valoraciones' ? $registro->reservacion?->cliente : $registro->cliente)?->nombre ?? 'Cliente sin ficha disponible'" /></h2>
                    </div>
                    @if ($seccion === 'movimientos')
                        <strong class="fidelidad-indicador" data-signo="{{ $registro->puntos > 0 ? 'positivo' : 'negativo' }}">{{ sprintf('%+d', $registro->puntos) }} {{ abs($registro->puntos) === 1 ? 'punto' : 'puntos' }}</strong>
                    @else
                        <span class="fidelidad-indicador">{{ $estados[$registro->estado] ?? ucfirst($registro->estado) }}</span>
                    @endif
                </header>
                @if ($seccion === 'valoraciones')
                    <div class="fidelidad-registro-meta">
                        <strong><x-identidad-admin :registro="$registro->servicio" :nombre="$registro->servicio?->nombre ?? 'Servicio no disponible'" /></strong>
                        <span><span aria-hidden="true">★</span> {{ $registro->estrellas }} de 5</span>
                    </div>
                    @if ($registro->comentario)<blockquote>{{ $registro->comentario }}</blockquote>@endif
                    @if ($registro->motivo_moderacion)<p class="field-help">Motivo para ocultarla · {{ $registro->motivo_moderacion }}</p>@endif
                    <details class="fidelidad-moderar">
                        <summary>{{ $registro->estado === 'pendiente' ? 'Revisar publicación' : 'Gestionar visibilidad' }}</summary>
                        <p class="field-help">Las opiniones críticas también se publican. Oculta solo contenido inapropiado o que exponga datos personales. La valoración se conserva en el historial.</p>
                        @if ($registro->estado !== 'publicada')
                            <form method="POST" action="{{ route('fidelidad.moderar', $registro->id) }}">
                                @csrf @method('PATCH')
                                <button class="button button-primary" name="estado" value="publicada">{{ $registro->estado === 'oculta' ? 'Volver a publicar' : 'Publicar en catálogo' }}</button>
                            </form>
                        @endif
                        @if ($registro->estado !== 'oculta')
                            <form class="fidelidad-ocultar" method="POST" action="{{ route('fidelidad.moderar', $registro->id) }}">
                                @csrf @method('PATCH')
                                <label class="field">Motivo para ocultar <input class="control" name="motivo_moderacion" maxlength="255" required></label>
                                <button class="button button-outline" name="estado" value="oculta">Ocultar del catálogo</button>
                            </form>
                        @endif
                    </details>
                @else
                    <div class="fidelidad-registro-meta">
                        <strong>{{ $seccion === 'movimientos' ? $tipos[$registro->tipo] : ($registro->beneficio_nombre ?? 'Cortesía de cumpleaños') }}</strong>
                        <span>{{ $seccion === 'cumpleanos' ? $registro->anio.' · ' : '' }}{{ $registro->venta?->referencia() ?? 'Venta archivada' }}</span>
                    </div>
                    @if ($seccion === 'movimientos')
                        @if ($registro->beneficio_nombre)<p>{{ $registro->beneficio_nombre }}</p>@endif
                        @if ($registro->tipo === 'acreditacion' && $registro->venta)
                            <p class="field-help">Por una compra de L {{ $registro->venta->total }}@if ($registro->venta->detalles->isNotEmpty()) · {{ $registro->venta->detalles->pluck('nombre_acordado')->unique()->join(', ') }}@endif</p>
                        @endif
                        <dl class="fidelidad-saldos">
                            <div><dt>Saldo anterior</dt><dd>{{ (int) $registro->puntos_anteriores }}</dd></div>
                            <div><dt>{{ $registro->puntos > 0 ? 'Puntos sumados' : 'Puntos descontados' }}</dt><dd>{{ sprintf('%+d', $registro->puntos) }}</dd></div>
                            <div><dt>Saldo resultante</dt><dd>{{ (int) $registro->puntos_anteriores + $registro->puntos }}</dd></div>
                        </dl>
                    @endif
                @endif
            </article>
        @empty
            <div class="card"><p>No hay registros que coincidan con la búsqueda.</p></div>
        @endforelse
    </section>
    @include('comercio.paginacion',['paginas'=>$registros])
</div>
@endsection
