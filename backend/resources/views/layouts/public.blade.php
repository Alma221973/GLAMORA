@extends('layouts.base')

@section('shell')
    <header class="site-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>SALÓN DE BELLEZA</span></span>
            </a>
            <nav aria-label="Principal">
                <a href="{{ route('productos.catalogo') }}">Tienda</a>
                @can('reservar-en-linea')
                    <a href="{{ route('reservaciones.mias') }}">Mis reservaciones</a>
                    <a href="{{ route('comercio.mis-pedidos') }}">Mis pedidos</a>
                    <a href="{{ route('fidelidad.tarjeta') }}">Mi fidelidad</a>
                @endcan
                @can('ver-agenda-interna')
                    <a href="{{ route('reservaciones.index') }}">Reservaciones</a>
                @endcan
                <a href="{{ route('servicios.catalogo') }}">Servicios</a>
                @can('viewAny', \App\Models\Servicio::class)
                    <a href="{{ route('servicios.index') }}">Gestionar servicios</a>
                @endcan
                @can('viewAny', \App\Models\Empleado::class)
                    <a href="{{ route('empleados.index') }}">Empleados</a>
                @endcan
                @can('viewAny', \App\Models\Cliente::class)
                    <a href="{{ route('clientes.index') }}">Clientes</a>
                @endcan
                <a href="{{ url('/') }}">Inicio</a>
                <a href="{{ url('/#experiencia') }}">La experiencia</a>
                @guest
                    <a href="{{ route('login') }}">Iniciar sesión</a>
                @endguest
                @can('access-admin')
                    <a href="{{ route('admin.dashboard') }}">Administración</a>
                @endcan
            </nav>
            <x-theme-toggle />
            @auth
                <x-logout-form />
            @endauth
        </div>
    </header>
    <main id="contenido" tabindex="-1">
        @if (session('exito'))
            <p class="container notice notice-success" role="status">{{ session('exito') }}</p>
        @endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="wordmark" href="{{ url('/') }}">GLAMORA</a>
            <span>Salón de belleza</span>
        </div>
    </footer>
@endsection
