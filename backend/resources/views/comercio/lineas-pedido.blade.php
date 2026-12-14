@foreach ($registro->detalles as $detalle)
    @php($producto = $detalle->producto)
    <article class="retiro-linea">
        @if ($producto && !$producto->trashed() && $producto->estado === 'activo')
            @include('comercio.imagen')
        @else
            <div class="servicio-imagen"><x-brand-leaves /></div>
        @endif
        <div>
            <h3><x-identidad-admin :registro="$producto" :nombre="$detalle->nombre_acordado" :foto="false" /></h3>
            <p>{{ $detalle->cantidad }} × L {{ $detalle->precio_unitario }}</p>
        </div>
        <strong>L {{ \App\Actions\GestionarComercio::importe(\App\Actions\GestionarComercio::centavos($detalle->precio_unitario) * $detalle->cantidad) }}</strong>
    </article>
@endforeach
