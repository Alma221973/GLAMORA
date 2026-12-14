@extends('layouts.admin')
@section('title','Punto de venta · GLAMORA')
@section('content')
@php
    $origen = ! $venta && request()->filled('cita') ? $citas->firstWhere('id', request()->integer('cita')) : null;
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
        <section class="card reserva-formulario" id="catalogo-pos">
            <h2>Agregar artículos</h2>
            <a class="link-accion pos-salto" href="#resumen-pos">Ir al resumen de venta <span aria-hidden="true">↓</span></a>
            <label class="field">Buscar por nombre o SKU <input class="control" type="search" data-buscar placeholder="Busca en productos y servicios"></label>
            <ul class="comercio-articulos" role="list">
                @foreach ($productos as $producto)
                    <li data-articulo class="comercio-articulo" data-texto="{{ $producto->nombre }} {{ $producto->sku }}">
                        @include('comercio.imagen')
                        <div><strong><x-identidad-admin :registro="$producto" :foto="false" /></strong><p>{{ $producto->existencia-$producto->reservadas }} disponibles · L {{ $producto->precio }}</p>
                            <button type="button" class="button button-outline" data-agregar data-tipo="producto" data-id="{{ $producto->id }}" data-nombre="{{ $producto->nombre }}" data-precio="{{ $producto->precio }}" @disabled($producto->existencia===$producto->reservadas)>Agregar</button>
                        </div>
                    </li>
                @endforeach
                @foreach ($servicios as $servicio)
                    <li data-articulo class="comercio-articulo" data-texto="{{ $servicio->nombre }} {{ $servicio->categoria }}">
                        <div><strong><x-identidad-admin :registro="$servicio" /></strong><p>Servicio · L {{ $servicio->precio }}</p>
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
            <a class="pos-salto clientes-volver" href="#catalogo-pos">↑ Agregar artículos</a>
            <div class="pos-persona">
                <span class="clientes-ceja">Cliente</span>
                <button type="button" class="control" data-persona aria-haspopup="dialog">Venta de mostrador</button>
                <select name="cliente_id" hidden>
                    <option value="">Venta de mostrador</option>
                    @include('clientes.opciones', ['actual' => $venta?->cliente_id ?? $origen?->cliente_id])
                </select>
                <dialog class="cita-selector" aria-labelledby="titulo-persona">
                    <header><h2 id="titulo-persona">Elegir cliente</h2><button type="button" class="button button-outline" data-cerrar aria-label="Cerrar">×</button></header>
                    <input type="search" class="control" aria-label="Buscar cliente" placeholder="Código, nombre o teléfono" autofocus>
                    <div data-personas data-alternativas></div>
                    <p hidden data-vacio>Sin coincidencias. Prueba con otro nombre.</p>
                </dialog>
            </div>
            <label class="field" hidden data-contenedor-cita>Agregar una cita completada
                <select class="control" name="reservacion_id" data-cita>
                    <option value="">Sin cita</option>
                    @foreach ($citas as $cita)
                        @php($importe = $cita->detalles->sum(fn ($d) => \App\Actions\GestionarComercio::centavos($d->precio_acordado)))
                        <option value="{{ $cita->id }}" data-cliente="{{ $cita->cliente_id }}" data-importe="{{ $importe }}"
                            data-servicios="{{ $cita->detalles->pluck('servicio_id')->join(',') }}"
                            @selected((int) old('reservacion_id', $venta?->reservacion_id ?? $origen?->id) === $cita->id)>
                            {{ $cita->inicio_at->timezone('America/Tegucigalpa')->format('d/m/Y H:i') }} · {{ $cita->detalles->pluck('servicio.nombre')->join(', ') }} · L {{ \App\Actions\GestionarComercio::importe($importe) }}
                        </option>
                    @endforeach
                </select>
            </label>
            <div class="pos-contenido">
            <p class="field-help" data-nota hidden></p>
            <p class="field-help" data-sin-lineas>Agrega artículos o selecciona una cita del cliente.</p>
            <ul data-lineas class="comercio-lineas" role="list">
                @foreach ($filas as $i=>$fila)
                    @php($oferta=($fila['tipo']==='producto'?$productos:$servicios)->firstWhere('id',$fila['id']))
                    @if ($oferta)
                        <li data-linea data-tipo="{{ $fila['tipo'] }}" data-id="{{ $fila['id'] }}" data-precio="{{ $venta?->detalles->first(fn ($d) => ($fila['tipo']==='producto'?$d->producto_id:$d->servicio_id)==$fila['id'])?->precio_unitario ?? $oferta->precio }}">
                            <strong>{{ $oferta->nombre }}</strong><span data-subtotal></span><input type="hidden" data-campo="tipo" name="items[{{ $i }}][tipo]" value="{{ $fila['tipo'] }}"><input type="hidden" data-campo="id" name="items[{{ $i }}][id]" value="{{ $fila['id'] }}">
                            <label class="field">Cantidad <input class="control" data-campo="cantidad" name="items[{{ $i }}][cantidad]" type="number" min="1" max="1000" required value="{{ $fila['cantidad'] }}"></label>
                            <button type="button" class="button button-outline" data-quitar>Quitar</button>
                        </li>
                    @endif
                @endforeach
            </ul>
            <template data-fila><li data-linea><strong data-nombre></strong><span data-subtotal></span>
                <input type="hidden" data-campo="tipo"><input type="hidden" data-campo="id">
                <label class="field">Cantidad <input class="control" data-campo="cantidad" value="1" type="number" min="1" max="1000" required></label>
                <button type="button" class="button button-outline" data-quitar>Quitar</button>
            </li></template>
            </div>
            <div class="pos-pie">
                <div class="caja-importe"><span>Total</span><strong data-total role="status"></strong></div>
                <button class="button button-primary" data-revisar>Revisar y cobrar →</button>
                <small>El cobro se confirma en el siguiente paso.</small>
            </div>
        </aside>
    </form>
</div>
<script src="{{ asset('comercio.js') }}" defer></script>
@endsection
