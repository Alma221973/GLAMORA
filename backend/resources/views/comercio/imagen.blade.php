@php($fotoDemostracion = $producto->fotoDemostracion())
<div class="servicio-imagen comercio-foto">
    @if ($producto->imagen_ruta || $fotoDemostracion)
        <img src="{{ route('productos.imagen',$producto->id) }}" alt="{{ $fotoDemostracion ? 'Foto ilustrativa de '.$producto->nombre : $producto->nombre }}" loading="lazy" decoding="async">
        @if ($fotoDemostracion)
            <span class="comercio-foto-nota">Foto ilustrativa</span>
        @endif
    @else
        <x-brand-leaves />
    @endif
</div>
