@extends('layouts.admin')
@section('title', $producto->nombre.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>{{ $producto->nombre }}</h1><p>{{ $producto->sku }} · {{ $producto->categoria }} · L {{ $producto->precio }}</p><a href="{{ route('productos.index') }}">Volver a productos</a></div></header>
    @include('reservaciones.mensajes')
    <section class="card reserva-formulario">
        @include('comercio.imagen')
        <p>{{ $producto->descripcion }}</p><p>{{ $producto->existencia - $producto->reservadas }} disponibles</p>
        @if ($admin)
            <p>{{ $producto->existencia }} en existencia · {{ $producto->reservadas }} apartadas</p>
            <div class="clientes-acciones">
                <a class="button button-outline" href="{{ route('productos.edit',$producto) }}">Editar</a>
                <form method="POST" action="{{ route('productos.destroy',$producto) }}" onsubmit="return confirm('¿Archivar este producto?')">@csrf @method('DELETE')<button class="button button-outline">Archivar</button></form>
            </div>
        @endif
    </section>
    @if ($admin)
        <section class="card reserva-formulario reserva-pasos">
            <h2>Inventario</h2>
            <form class="reserva-filtros" method="POST" action="{{ route('productos.ajustar',$producto) }}">
                @csrf <input type="hidden" name="clave_operacion" value="{{ old('clave_operacion', (string) \Illuminate\Support\Str::uuid()) }}">
                <label class="field">Tipo <select class="control" name="tipo"><option value="entrada">Entrada</option><option value="ajuste">Ajuste</option></select></label>
                <label class="field">Cambio en unidades <input class="control" name="cantidad" type="number" min="-1000000" max="1000000" required value="{{ old('cantidad') }}"></label>
                <label class="field">Motivo (obligatorio al ajustar) <input class="control" name="motivo" maxlength="255" value="{{ old('motivo') }}"></label>
                <button class="button button-primary">Registrar</button>
            </form>
            @forelse ($movimientos as $m)
                <p>{{ ucfirst($m->tipo) }} · Existencia {{ $m->delta_existencia }} · Apartadas {{ $m->delta_reservadas }} {{ $m->motivo }} · {{ $m->created_at?->setTimezone('America/Tegucigalpa')->format('d/m/Y H:i') }}</p>
            @empty <p>Aún no hay movimientos.</p>@endforelse
            @include('comercio.paginacion',['paginas'=>$movimientos])
        </section>
    @endif
</div>
@endsection
