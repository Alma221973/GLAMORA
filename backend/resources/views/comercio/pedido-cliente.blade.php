@php
    $paso = match ($registro->estado) {
        'pendiente_retiro' => 1, 'listo_retiro' => 2, 'recogido' => 3, default => 0,
    };
@endphp
<a class="retiro-volver" href="{{ route('comercio.mis-pedidos') }}">← Mis pedidos</a>
@include('reservaciones.mensajes')
<header class="retiro-portada">
    <x-brand-leaves />
    <p>GLAMORA · Tienda de belleza</p>
    <h1>Mi pedido</h1>
    <div>{{ $registro->created_at?->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }} · Retiro en el salón</div>
</header>
@if ($paso)
    <ol class="retiro-progreso" aria-label="Seguimiento del pedido">
        @foreach (['Recibido', 'Listo para retirar', 'Recogido'] as $texto)
            <li @class(['alcanzado' => $loop->iteration <= $paso]) @if($loop->iteration === $paso) aria-current="step" @endif>
                <span aria-hidden="true">{{ $loop->iteration <= $paso ? '✓' : $loop->iteration }}</span>{{ $texto }}
            </li>
        @endforeach
    </ol>
@endif
<div class="checkout-grid retiro-grid">
    <section class="card retiro-productos">
        <h2>{{ match ($paso) {
            1 => 'Recibimos tu pedido', 2 => 'Ya puedes pasar a recogerlo',
            3 => 'Pedido recogido', default => 'Pedido cancelado',
        } }}</h2>
        @if ($paso === 1)<p>Tus productos están apartados. Espera a que el pedido esté listo antes de pasar por el salón.</p>@endif
        @include('comercio.lineas-pedido')
        <a class="button button-outline" href="{{ route('productos.catalogo') }}">Seguir comprando →</a>
    </section>
