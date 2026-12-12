<div class="servicio-imagen">
    @if ($servicio->imagen_ruta)
        <img src="{{ route('servicios.imagen', $servicio) }}" alt="Imagen de {{ $servicio->nombre }}" loading="lazy" decoding="async">
    @else
        <x-brand-leaves />
    @endif
</div>
