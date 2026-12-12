@extends('layouts.public')
@section('title','Carrito · GLAMORA')
@section('content')
<div class="container clientes-pagina">
    <header class="clientes-cabecera"><div><h1>Mi carrito</h1><a href="{{ route('productos.catalogo') }}">Seguir comprando</a></div></header>
    @include('reservaciones.mensajes')
    <div class="checkout-grid">
    <div class="reserva-lista">
        @php($total=0)
        @forelse ($carrito as $id=>$cantidad)
            @php($p=$productos->get($id))
            @php($total+= $p ? \App\Actions\GestionarComercio::centavos($p->precio)*$cantidad : 0)
            <article class="card reserva-fila"><div><strong>{{ $p?->nombre ?? 'Producto no disponible' }}</strong>@if ($p)<p>L {{ $p->precio }} por unidad</p>@endif</div>
                <form class="clientes-acciones" method="POST" action="{{ route('comercio.carrito.actualizar') }}">@csrf
                    <input type="hidden" name="producto_id" value="{{ $id }}">
                    @if ($p)<label class="field">Cantidad <input class="control" type="number" name="cantidad" min="0" max="1000" value="{{ $cantidad }}" required></label><button class="button button-outline">Actualizar</button>
                    @else <button class="button button-outline" name="cantidad" value="0">Quitar</button>@endif
                </form>
            </article>
        @empty <div class="card"><p>Tu carrito está vacío.</p></div>@endforelse
    </div>
    @if ($carrito)
        <form class="card checkout-resumen" method="POST" action="{{ route('comercio.mis-pedidos.store') }}">@csrf
            <input type="hidden" name="clave_solicitud" value="{{ $clave }}"><h2>Resumen del pedido</h2>
            <div><strong class="comercio-total">L {{ \App\Actions\GestionarComercio::importe($total) }}</strong><p>Pago al recoger en el salón</p></div>
            <button class="button button-primary">Confirmar pedido</button>
        </form>
    @endif
    </div>
</div>
@endsection
