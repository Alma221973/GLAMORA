@php($fotoDemostracion = $producto->fotoDemostracion())
<div class="servicio-imagen comercio-foto">
    @if ($producto->imagen_ruta || $fotoDemostracion)
        <img src="{{ route('productos.imagen',$producto->id) }}" alt="{{ $producto->nombre }}" loading="lazy" decoding="async">

    @else
        <x-brand-leaves />
    @endif
</div>
