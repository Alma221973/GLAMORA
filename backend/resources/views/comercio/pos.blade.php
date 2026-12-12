@extends('layouts.admin')
@section('title','Punto de venta · GLAMORA')
@section('content')
@php
    $filas=old('items',$venta?->detalles->filter(fn ($d) => $d->producto_id || !$venta->reservacion_id)
        ->map(fn ($d)=>['tipo'=>$d->producto_id?'producto':'servicio','id'=>$d->producto_id ?? $d->servicio_id,'cantidad'=>$d->cantidad])->values()->all() ?? []);
@endphp
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div>
        <div><h1>{{ $venta ? 'Editar venta #'.$venta->id : 'Punto de venta' }}</h1><p>Productos y servicios</p></div>
        <a class="button button-outline" href="{{ route('comercio.ventas') }}">Ver ventas</a>
    </header>
    @include('reservaciones.mensajes')
    <form class="comercio-pos" method="POST" action="{{ $venta ? route('comercio.ventas.update',$venta) : route('comercio.ventas.store') }}" data-pos>
        @csrf @if ($venta) @method('PUT') @else <input type="hidden" name="clave_solicitud" value="{{ old('clave_solicitud',$clave) }}"> @endif
        <section class="card reserva-formulario">
            <h2>Agregar artículos</h2>
            <a class="link-accion pos-salto" href="#resumen-pos">Ir al resumen de venta <span aria-hidden="true">↓</span></a>
            <label class="field">Buscar por nombre o SKU <input class="control" type="search" data-buscar placeholder="Busca en productos y servicios"></label>
            <ul class="comercio-articulos" role="list">
                @foreach ($productos as $producto)
                    <li data-articulo class="comercio-articulo" data-texto="{{ $producto->nombre }} {{ $producto->sku }}">
                        @include('comercio.imagen')
                        <div><strong>{{ $producto->nombre }}</strong><p>{{ $producto->existencia-$producto->reservadas }} disponibles · L {{ $producto->precio }}</p>
                            <button type="button" class="button button-outline" data-agregar data-tipo="producto" data-id="{{ $producto->id }}" data-nombre="{{ $producto->nombre }}" data-precio="{{ $producto->precio }}" @disabled($producto->existencia===$producto->reservadas)>Agregar</button>
                        </div>
                    </li>
                @endforeach
                @foreach ($servicios as $servicio)
                    <li data-articulo class="comercio-articulo" data-texto="{{ $servicio->nombre }} {{ $servicio->categoria }}">
                        <div><strong>{{ $servicio->nombre }}</strong><p>Servicio · L {{ $servicio->precio }}</p>
                            <button type="button" class="button button-outline" data-agregar data-tipo="servicio" data-id="{{ $servicio->id }}" data-nombre="{{ $servicio->nombre }}" data-precio="{{ $servicio->precio }}">Agregar</button>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p data-sin-resultados hidden>No hay artículos que coincidan.</p>
            <noscript><p>Activa JavaScript para agregar artículos a la venta.</p></noscript>
        </section>
        <aside class="card comercio-resumen" id="resumen-pos" tabindex="-1">
            <h2>Resumen de venta</h2>
            <label class="field">Cliente (opcional) <select class="control" name="cliente_id"><option value="">Venta de mostrador</option>
                @foreach ($clientes as $cliente)<option value="{{ $cliente->id }}" @selected((int) old('cliente_id',$venta?->cliente_id)===$cliente->id)>{{ $cliente->nombre }}</option>@endforeach
            </select></label>
            <label class="field">Número de reservación completada (opcional) <input class="control" type="number" min="1" name="reservacion_id" value="{{ old('reservacion_id',$venta?->reservacion_id) }}" data-cita></label>
            <ul data-lineas class="comercio-lineas" role="list">
                @foreach ($filas as $i=>$fila)
                    @php($oferta=($fila['tipo']==='producto'?$productos:$servicios)->firstWhere('id',$fila['id']))
                    @if ($oferta)
                        <li data-linea data-tipo="{{ $fila['tipo'] }}" data-id="{{ $fila['id'] }}" data-precio="{{ $venta?->detalles->first(fn ($d) => ($fila['tipo']==='producto'?$d->producto_id:$d->servicio_id)==$fila['id'])?->precio_unitario ?? $oferta->precio }}">
                            <strong>{{ $oferta->nombre }}</strong><input type="hidden" data-campo="tipo" name="items[{{ $i }}][tipo]" value="{{ $fila['tipo'] }}"><input type="hidden" data-campo="id" name="items[{{ $i }}][id]" value="{{ $fila['id'] }}">
                            <label class="field">Cantidad <input class="control" data-campo="cantidad" name="items[{{ $i }}][cantidad]" type="number" min="1" max="1000" required value="{{ $fila['cantidad'] }}"></label>
                            <button type="button" class="button button-outline" data-quitar>Quitar</button>
                        </li>
                    @endif
                @endforeach
            </ul>
            <template data-fila><li data-linea><strong data-nombre></strong>
                <input type="hidden" data-campo="tipo"><input type="hidden" data-campo="id">
                <label class="field">Cantidad <input class="control" data-campo="cantidad" value="1" type="number" min="1" max="1000" required></label>
                <button type="button" class="button button-outline" data-quitar>Quitar</button>
            </li></template>
            <p class="comercio-total" data-total role="status"></p><p class="field-help" data-nota hidden>Los servicios de la cita se suman al guardar.</p>
            <button class="button button-primary">Guardar y revisar cobro</button>
        </aside>
    </form>
</div>
<script src="{{ asset('comercio.js') }}" defer></script>
@endsection
