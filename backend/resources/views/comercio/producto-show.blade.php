@extends('layouts.admin')
@section('title', $producto->nombre.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>{{ $producto->nombre }}</h1><p>{{ $producto->referencia() }} · {{ $producto->sku }} · {{ $producto->categoria }} · L {{ $producto->precio }}</p><a class="clientes-volver" href="{{ route('productos.index') }}"><span aria-hidden="true">←</span> Volver a productos</a></div></header>
    @include('reservaciones.mensajes')
    <section class="card reserva-formulario ficha-stock">
        @include('comercio.imagen')
        <div>
            <p>{{ $producto->descripcion }}</p>
            <dl class="stock-cifras">
                @if ($admin)
                    <div><dt>En almacén</dt><dd>{{ $producto->existencia }}</dd></div>
                    <div><dt>Apartadas</dt><dd>{{ $producto->reservadas }}</dd></div>
                @endif
                <div><dt>Disponibles</dt><dd>{{ $producto->existencia - $producto->reservadas }}</dd></div>
            </dl>
        </div>
        @if ($admin)
            <div class="clientes-acciones">
                <a class="button button-outline" href="{{ route('productos.edit',$producto) }}">Editar</a>
                <form method="POST" action="{{ route('productos.destroy',$producto) }}" onsubmit="return confirm('¿Eliminar este producto del catálogo?')">@csrf @method('DELETE')<button class="button button-outline ficha-eliminar">Eliminar producto</button></form>
            </div>
        @endif
    </section>
    @if ($admin)
        <section class="card reserva-formulario reserva-pasos">
            <h2>Inventario</h2>
            <form data-inventario class="reserva-filtros" method="POST" action="{{ route('productos.ajustar',$producto) }}">
                @csrf <input type="hidden" name="clave_operacion" value="{{ old('clave_operacion', (string) \Illuminate\Support\Str::uuid()) }}">
                <label class="field">Tipo <select class="control" name="tipo"><option value="entrada">Entrada</option><option value="ajuste" @selected(old('tipo') === 'ajuste')>Ajuste</option></select></label>
                <label class="field">Unidades <input class="control" name="cantidad" type="number" min="-1000000" max="1000000" required value="{{ old('cantidad') }}"></label>
                <label class="field">Motivo (obligatorio al ajustar) <input class="control" name="motivo" maxlength="255" value="{{ old('motivo') }}"></label>
                <button class="button button-primary">Registrar movimiento</button>
                <small class="stock-ayuda">Una entrada suma unidades. Para retirar unidades usa un ajuste con cantidad negativa y explica el motivo.</small>
            </form>
            <details class="inventario-historial" @if ($movimientos->currentPage() > 1) open @endif>
                <summary>Movimientos de inventario <span>{{ $movimientos->total() }}</span></summary>
                <p class="field-help"><strong>Disponibles = en almacén − apartadas.</strong> Apartar una unidad la reserva para un pedido. Al cobrar y entregar, sale del almacén y deja de estar apartada.</p>
            @forelse ($movimientos as $m)
                <article class="registro-linea">
                    <div><strong>{{ ucfirst(str_replace('_', ' ', $m->tipo)) }}</strong>
                        <small class="registro-fecha">{{ $m->created_at?->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }}</small>
                        <p class="field-help">{{ match ($m->tipo) {
                            'venta' => $m->delta_reservadas < 0 ? 'Entrega de un pedido que ya tenía unidades reservadas.' : 'Venta directa que retiró unidades del almacén.',
                            'apartado' => 'Unidades reservadas para un pedido. Siguen en el almacén.',
                            'entrada' => 'Ingreso de unidades al almacén.',
                            'liberacion' => 'El pedido se canceló y las unidades vuelven a estar disponibles.',
                            'devolucion' => 'Las unidades devueltas regresaron al almacén.',
                            'ajuste' => 'Corrección del conteo de inventario.',
                            default => 'Cambio registrado en el inventario.',
                        } }}</p>
                        @if ($m->motivo)<p>{{ $m->motivo }}</p>@endif
                    </div>
                    <div>
                        @if ($m->delta_existencia)<strong>{{ sprintf('%+d', $m->delta_existencia) }} en almacén</strong>@endif
                        @if ($m->delta_reservadas)<span>{{ sprintf('%+d', $m->delta_reservadas) }} apartadas</span>@endif
                    </div>
                </article>
            @empty <p>Aún no hay movimientos.</p>@endforelse
                @include('comercio.paginacion',['paginas'=>$movimientos])
            </details>
        </section>
    @endif
</div>
@endsection
