@extends('layouts.public')
@section('title', 'Mis pedidos · GLAMORA')
@section('content')
<div class="container clientes-pagina pedidos-personales">
    <header class="clientes-cabecera">
        <div><p class="eyebrow">Tienda de belleza</p><h1>Mis pedidos</h1>
            <p>{{ $filas->total() }} {{ $filas->total() === 1 ? 'pedido' : 'pedidos' }}</p>
        </div>
        <a class="button button-primary" href="{{ route('productos.catalogo') }}">Ver tienda →</a>
    </header>
    @include('reservaciones.mensajes')
    <nav class="citas-tabs" aria-label="Estado del pedido">
        @foreach(['activos'=>"Activos ($activos)", 'recogidos'=>'Pagados', 'cancelados'=>'Cancelados'] as $clave=>$titulo)
            <a href="{{ route('comercio.mis-pedidos', ['grupo'=>$clave, 'q'=>request('q')]) }}" @if($grupo === $clave) aria-current="page" @endif>{{ $titulo }}</a>
        @endforeach
    </nav>
    <form class="citas-buscar" action="{{ route('comercio.mis-pedidos') }}">
        <input type="hidden" name="grupo" value="{{ $grupo }}">
        <input class="control" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar por producto" aria-label="Buscar por producto" maxlength="100">
        <button class="button button-primary">Buscar</button>
        <a class="button button-outline" href="{{ route('comercio.mis-pedidos', ['grupo'=>$grupo]) }}">Limpiar</a>
    </form>
    <div class="reserva-lista">
        @forelse($filas as $pedido)
            @php
                $pagado = $pedido->estado === 'recogido' && $pedido->venta?->estado === 'finalizada' && $pedido->venta->cliente_id === $pedido->cliente_id;
                $producto = $pedido->detalles->first()?->producto;
                $estado = match($pedido->estado) {
                    'listo_retiro' => 'Listo para recoger', 'pendiente_retiro' => 'En preparación',
                    'recogido' => 'Recogido', default => 'Cancelado',
                };
            @endphp
            @if($grupo === 'activos' && ($anterior ?? null) !== $pedido->estado)
                <h2>{{ $pedido->estado === 'listo_retiro' ? 'Listos para recoger' : 'En preparación' }}</h2>
            @endif
            @php($anterior = $pedido->estado)
            <article class="card pedido-personal">
                @if($producto && !$producto->trashed() && $producto->estado === 'activo')
                    @include('comercio.imagen')
                @else
                    <div class="servicio-imagen"><x-brand-leaves /></div>
                @endif
                <div>
                    <span class="reserva-estado pedido-{{ $pedido->estado }}">{{ $estado }}</span>
                    @if($pagado)<span class="reserva-estado factura-pagada">Pagado</span>@endif
                    <h2>{{ $pedido->detalles->pluck('nombre_acordado')->take(2)->join(' · ') }}{{ $pedido->detalles->count() > 2 ? ' y '.($pedido->detalles->count()-2).' más' : '' }}</h2>
                    <small>{{ $pedido->created_at->timezone('America/Tegucigalpa')->locale('es')->translatedFormat('d M Y · H:i') }}</small>
                </div>
                <strong>L {{ $pedido->total }}</strong>
                <div class="pedido-enlaces">
                    <a class="button button-outline" href="{{ route('comercio.mis-pedidos.show', $pedido) }}">Ver detalle →</a>
                    @if($pagado)
                        <a class="button button-primary" href="{{ route('comercio.factura', $pedido) }}">Ver factura</a>
                    @endif
                </div>
            </article>
        @empty
            <section class="card empty-panel"><x-brand-leaves />
                <h2>{{ request()->filled('q') ? 'No encontramos pedidos con ese producto' : ($grupo === 'recogidos' ? 'No tienes pedidos pagados' : "No tienes pedidos $grupo") }}</h2>
                <a href="{{ request()->filled('q') ? route('comercio.mis-pedidos') : route('productos.catalogo') }}">{{ request()->filled('q') ? 'Ver todos mis pedidos' : 'Explorar la tienda' }}</a>
            </section>
        @endforelse
    </div>
    @include('comercio.paginacion', ['paginas'=>$filas])
</div>
@endsection
