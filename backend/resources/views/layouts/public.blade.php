@extends('layouts.base')

@section('shell')
    @php($inicio = match (true) {
        auth()->user()?->can('reservar-en-linea') === true => 'cuenta',
        auth()->user()?->can('trabajo') === true => 'trabajo',
        default => 'home',
    })
    <header class="site-header public-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route($inicio) }}" aria-label="GLAMORA, inicio">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>SALÓN DE BELLEZA</span></span>
            </a>
            <nav id="navegacion-publica" class="public-nav" aria-label="Principal" data-menu>
                @if($inicio === 'cuenta')
                    <x-admin-link :href="route('cuenta')" :active="request()->routeIs('cuenta')">Mi cuenta</x-admin-link>
                @elseif($inicio === 'trabajo')
                    <x-admin-link :href="route('trabajo')">Mi trabajo</x-admin-link>
                @else
                    <x-admin-link :href="route('home')" :active="request()->routeIs('home')">Inicio</x-admin-link>
                @endif
                <x-admin-link :href="route('servicios.catalogo')" :active="request()->routeIs('servicios.catalogo')">Servicios</x-admin-link>
                <x-admin-link :href="route('productos.catalogo')" :active="request()->routeIs('productos.catalogo')">Tienda</x-admin-link>
                @can('reservar-en-linea')
                    <x-admin-link :href="route('cotizador')" :active="request()->routeIs('cotizador')">Cotizador</x-admin-link>
                @endcan
                @guest
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                    <a href="{{ route('registro') }}">Registrarse</a>
                @endguest
            </nav>
            <div class="site-tools">
                <button class="button button-outline menu-toggle" type="button" hidden data-menu-toggle="navegacion-publica" aria-controls="navegacion-publica" aria-expanded="false">Menú</button>
                <x-theme-toggle />

                @auth<x-logout-form />@endauth
            </div>
        </div>
    </header>
    <main id="contenido" tabindex="-1">
        @if (session('exito') || session('error'))<div class="container page-feedback"><x-flash-messages /></div>@endif
        @if(request()->routeIs('reservaciones.mias*', 'comercio.carrito', 'comercio.mis-pedidos*', 'fidelidad.tarjeta', 'perfil'))
            <div class="container cuenta-retorno"><a href="{{ route('cuenta') }}">← Mi cuenta</a></div>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="wordmark" href="{{ route($inicio) }}">GLAMORA</a>
            <nav aria-label="Explora GLAMORA">
                <a href="{{ route('servicios.catalogo') }}">Servicios</a>
                <a href="{{ route('productos.catalogo') }}">Tienda</a>
                @can('reservar-en-linea')<a href="{{ route('cotizador') }}">Cotizador</a>@endcan
            </nav>
        </div>
    </footer>
@endsection
