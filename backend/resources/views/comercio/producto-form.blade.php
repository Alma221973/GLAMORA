@extends('layouts.admin')
@section('title', ($producto->exists ? 'Editar producto' : 'Nuevo producto').' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div><h1>{{ $producto->exists ? 'Editar producto' : 'Nuevo producto' }}</h1><a class="clientes-volver" href="{{ route('productos.index') }}"><span aria-hidden="true">←</span> Volver a productos</a></div></header>
    @include('reservaciones.mensajes')
    <form class="card reserva-formulario" method="POST" enctype="multipart/form-data" action="{{ $producto->exists ? route('productos.update',$producto) : route('productos.store') }}">
        @csrf @if ($producto->exists) @method('PUT') @endif
        <div class="reserva-filtros">
            <label class="field">SKU <input class="control" name="sku" required pattern="[A-Za-z0-9._\-]+" maxlength="40" value="{{ old('sku',$producto->sku) }}"></label>
            <label class="field">Nombre <input class="control" name="nombre" required maxlength="120" value="{{ old('nombre',$producto->nombre) }}"></label>
            <label class="field">Categoría <input class="control" name="categoria" required maxlength="80" value="{{ old('categoria',$producto->categoria) }}"></label>
            <label class="field">Precio (L) <input class="control" name="precio" type="number" required min="0.01" max="99999999.99" step="0.01" value="{{ old('precio',$producto->precio) }}"></label>
            <label class="field">Estado <select class="control" name="estado">@foreach (['activo','inactivo'] as $estado)<option @selected(old('estado',$producto->estado)===$estado)>{{ $estado }}</option>@endforeach</select></label>
        </div>
        <label class="field">Descripción (opcional) <textarea class="control" name="descripcion" maxlength="2000">{{ old('descripcion',$producto->descripcion) }}</textarea></label>
        <label class="field">Fotografía (opcional) <input class="control" name="imagen" type="file" accept="image/jpeg,image/png,image/webp"></label>
        <p class="field-help">JPEG, PNG o WebP. Máximo 3 MB.</p>
        <button class="button button-primary">Guardar producto</button>
    </form>
</div>
@endsection
