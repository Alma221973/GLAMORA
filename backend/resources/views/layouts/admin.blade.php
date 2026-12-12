@extends('layouts.base')

@section('title', 'Administración · GLAMORA')

@section('shell')
    <header class="site-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>ADMINISTRACIÓN</span></span>
            </a>
            @if (auth()->check())
                <nav aria-label="Gestión">
                    @can('administrar', \App\Models\ValoracionServicio::class)
                        <a href="{{ route('fidelidad.historial') }}">Fidelidad</a>
                    @endcan
                    @can('administrar', \App\Models\Nomina::class)
                        <a href="{{ route('nominas.index') }}">Nóminas</a>
                    @endcan
                    @can('operar', \App\Models\Venta::class)
                        <a href="{{ route('productos.index') }}">Productos</a>
                        <a href="{{ route('comercio.pos') }}">POS</a>
                        <a href="{{ route('comercio.pedidos') }}">Pedidos</a>
                    @endcan
                    @can('ver-agenda-interna')
                        <a href="{{ route('reservaciones.index') }}">Reservaciones</a>
                    @endcan
                    @can('viewAny', \App\Models\Cliente::class)
                        <a href="{{ route('clientes.index') }}">Clientes</a>
                    @endcan
                    @can('viewAny', \App\Models\Empleado::class)
                        <a href="{{ route('empleados.index') }}">Empleados</a>
                    @endcan
                    @can('viewAny', \App\Models\Servicio::class)
                        <a href="{{ route('servicios.index') }}">Servicios</a>
                    @endcan
                </nav>
            @endif
            <x-theme-toggle />
            @auth
                <x-logout-form />
            @endauth
        </div>
    </header>
    <main class="container admin-content @yield('admin-content-class')" id="contenido" tabindex="-1">
        @if (session('exito'))
            <p class="notice notice-success" role="status">{{ session('exito') }}</p>
        @endif
        @if (session('error'))
            <p class="notice notice-error" role="alert">{{ session('error') }}</p>
        @endif
        @yield('content')
    </main>
@endsection
