@extends('layouts.base')

@section('shell')
    <header class="site-header public-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}" aria-label="GLAMORA, inicio">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>SALÓN DE BELLEZA</span></span>
            </a>
            <nav id="navegacion-publica" class="public-nav" aria-label="Principal" data-menu>
                <x-admin-link :href="route('servicios.catalogo')" :active="request()->routeIs('servicios.catalogo')">Servicios</x-admin-link>
                <x-admin-link :href="route('productos.catalogo')" :active="request()->routeIs('productos.catalogo')">Tienda</x-admin-link>
                <x-admin-link :href="route('cotizador')" :active="request()->routeIs('cotizador')">Cotizador</x-admin-link>
                @if (config('reservaciones.horario_salon') && (auth()->guest() || auth()->user()->can('reservar-en-linea')))
                    <a class="public-reservar-movil" href="{{ route('reservaciones.online') }}">Reservar</a>
                @endif
                @guest
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                @endguest
                @can('reservar-en-linea')
                    <details class="public-cuenta">
                        <summary>Mi cuenta</summary>
                        <div>
                            <a href="{{ route('reservaciones.mias') }}">Mis reservaciones</a>
                            <a href="{{ route('comercio.carrito') }}">Mi carrito</a>
                            <a href="{{ route('comercio.mis-pedidos') }}">Mis pedidos</a>
                            <a href="{{ route('fidelidad.tarjeta') }}">Mi fidelidad</a>
                        </div>
                    </details>
                @endcan
                @can('access-admin')
                    <a href="{{ route('admin.dashboard') }}">Administración</a>
                @elsecan('trabajo')
                    <details class="public-cuenta">
                        <summary>Trabajo</summary>
                        <div>
                            @can('ver-agenda-interna')<a href="{{ route('reservaciones.index') }}">Agenda interna</a>@endcan
                            @can('operar', \App\Models\Venta::class)<a href="{{ route('comercio.pos') }}">Punto de venta</a>@endcan
                            @if(auth()->user()->permite('fidelidad:administrar'))<a href="{{ route('fidelidad.historial') }}">Fidelidad</a>@endif
                            @can('viewAny', \App\Models\Cliente::class)<a href="{{ route('clientes.index') }}">Clientes</a>@endcan
                            @can('viewAny', \App\Models\Empleado::class)<a href="{{ route('empleados.index') }}">Empleados</a>@endcan
                            @can('viewAny', \App\Models\Servicio::class)<a href="{{ route('servicios.index') }}">Gestionar servicios</a>@endcan
                        </div>
                    </details>
                @endcan
            </nav>
            <div class="site-tools">
                <button class="button button-outline menu-toggle" type="button" hidden data-menu-toggle="navegacion-publica" aria-controls="navegacion-publica" aria-expanded="false">Menú</button>
                <x-theme-toggle />
                @if (config('reservaciones.horario_salon') && (auth()->guest() || auth()->user()->can('reservar-en-linea')))
                    <a class="button button-primary public-reservar" href="{{ route('reservaciones.online') }}">Reservar</a>
                @endif
                @auth<x-logout-form />@endauth
            </div>
        </div>
    </header>
    <main id="contenido" tabindex="-1">
        @if (session('exito') || session('error'))<div class="container page-feedback"><x-flash-messages /></div>@endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="wordmark" href="{{ route('home') }}">GLAMORA</a>
            <nav aria-label="Explora GLAMORA">
                <a href="{{ route('servicios.catalogo') }}">Servicios</a>
                <a href="{{ route('productos.catalogo') }}">Tienda</a>
                <a href="{{ route('cotizador') }}">Cotizador</a>
            </nav>
        </div>
    </footer>
@endsection
