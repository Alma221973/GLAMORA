@extends('layouts.public')
@section('title','Mi carrito · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera">
        <div><p class="eyebrow">Tienda de belleza</p><h1>Mi carrito</h1></div>
    </header>
    @include('reservaciones.mensajes')
    <p data-bolsa-aviso role="status"></p>
    <div class="checkout-grid">
        <div class="bolsa-lista">
            @foreach ($carrito as $id => $cantidad)
                @php
                    $producto = $productos->get($id);
                    $nombre = $producto?->nombre ?? 'Producto no disponible';
                    $maximo = $producto ? min(1000, $producto->existencia - $producto->reservadas) : 0;
                @endphp
                <article class="card bolsa-item">
                    @if ($producto)
                        @include('comercio.imagen')
                    @else
                        <div class="servicio-imagen"><x-brand-leaves /></div>
                    @endif
                    <div>
                        <small class="referencia">{{ $producto?->categoria }}</small>
                        <h2>{{ $nombre }}</h2>
                        @if($producto)<p>L {{ $producto->precio }} por unidad</p>@endif
                        @if($cantidad > $maximo)<p data-stock role="alert">Disponible para comprar: {{ $maximo }}</p>@endif
                    </div>
                    <form data-bolsa data-nombre="{{ $nombre }}" method="POST" action="{{ route('comercio.carrito.actualizar') }}">
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $id }}">
                        @if ($maximo)
                            <div class="bolsa-pasos">
                                <button type="button" data-paso="-1" aria-label="Restar una unidad de {{ $nombre }}">−</button>
                                <input aria-label="Cantidad de {{ $nombre }}" type="number" inputmode="numeric" name="cantidad" min="1" max="{{ $maximo }}" value="{{ $cantidad }}" required>
                                <button type="button" data-paso="1" aria-label="Sumar una unidad de {{ $nombre }}">+</button>
                            </div>
                            <noscript><button class="button button-outline">Guardar cantidad</button></noscript>
                        @endif
                        <button class="bolsa-quitar" type="submit" name="quitar" value="1" formnovalidate aria-label="Eliminar {{ $nombre }}">Eliminar</button>
                    </form>
                    <strong data-subtotal="{{ $id }}">{{ $producto ? 'L '.$resumen['subtotales'][$id] : '—' }}</strong>
                </article>
            @endforeach
        </div>
        @if ($carrito)
            <form class="card checkout-resumen bolsa-resumen" data-pedido method="POST" action="{{ route('comercio.mis-pedidos.store') }}">
                @csrf
                <input type="hidden" name="clave_solicitud" value="{{ $clave }}">
                <h2>Resumen del pedido</h2>
                <div class="bolsa-cuenta"><span>Unidades</span><strong data-unidades>{{ $resumen['unidades'] }}</strong></div>
                <div>Total a pagar<strong class="comercio-total" data-total>L {{ $resumen['total'] }}</strong></div>
                <p>Pago al recoger en el salón</p>
                <p data-revisar @if($resumen['disponible']) hidden @endif>Revisa las cantidades o elimina los productos no disponibles.</p>
                <button class="button button-primary" @disabled(!$resumen['disponible'])>Confirmar pedido</button>
            </form>
        @endif
    </div>
    <section data-bolsa-vacia class="card empty-panel" @if($carrito) hidden @endif>
        <x-brand-leaves /><h2>Tu carrito está vacío</h2>
        <a class="button button-primary" href="{{ route('productos.catalogo') }}">Explorar la tienda</a>
    </section>
</div>
<script src="{{ asset('carrito.js') }}" defer></script>
@endsection
