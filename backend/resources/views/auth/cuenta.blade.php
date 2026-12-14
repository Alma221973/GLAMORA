@extends('layouts.public')
@section('title', 'Mi cuenta · GLAMORA')
@section('content')
@php
    $unidades = array_sum(session('carrito_glamora', []));
    $opciones = [
        ['reservaciones.mias', 'Mis reservaciones', ($cantidad === 1 ? '1 próxima cita' : "$cantidad próximas citas").($porValorar ? " · $porValorar por valorar" : ''), 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2ZM7 3v4m10-4v4M3 10h18m-13 5 3 3 5-5'],
        ['comercio.carrito', 'Mi carrito', $unidades ? ($unidades === 1 ? '1 producto' : "$unidades productos") : 'Tu carrito está vacío. Explora la tienda para empezar.', 'M4 8h16l1 13H3L4 8Zm4 2V6a4 4 0 0 1 8 0v4'],
        ['comercio.mis-pedidos', 'Mis pedidos', $listos ? ($listos === 1 ? '1 pedido listo para recoger' : "$listos pedidos listos para recoger") : 'Consulta tus pedidos y comprobantes.', 'M3 7l9-5 9 5v10l-9 5-9-5ZM3 7l9 5 9-5m-9 5v10M7.5 4.5l9 5V14'],
        ['fidelidad.tarjeta', 'Mis beneficios', $puntos === 1 ? '1 punto disponible' : "$puntos puntos disponibles", 'M12 21 3.7 12.5C-2 6.6 6.8-.3 12 6.4 17.2-.3 26 6.6 20.3 12.5Z'],
        ['perfil', 'Mi perfil', 'Actualiza tu nombre y consulta tu correo de acceso.', 'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21v-2a8 6 0 0 1 16 0v2Z'],
    ];
@endphp
<div class="container cuenta-hub">
    <header class="cuenta-saludo">
        <div>
            @include('auth.avatar')
            <p>Mi cuenta</p>
            <h1>Hola, <em>{{ Str::before(trim(auth()->user()->name), ' ') }}</em></h1>
        </div>
    </header>
    @include('reservaciones.recordatorio')
    <nav class="cuenta-opciones" aria-label="Secciones de mi cuenta">
        @foreach ($opciones as [$ruta, $titulo, $texto, $icono])
            <a class="cuenta-opcion" href="{{ route($ruta) }}">
                <span class="cuenta-icono">
                    <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="{{ $icono }}"/></svg>
                </span>
                <span class="cuenta-flecha" aria-hidden="true">↗</span>
                <h2>{{ $titulo }} @if($ruta === 'comercio.carrito')<small aria-label="{{ $unidades }} unidades">{{ $unidades }}</small>@endif</h2>
                <p>{{ $texto }}</p>
            </a>
        @endforeach
    </nav>
</div>
@endsection
