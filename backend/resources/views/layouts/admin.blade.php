@extends('layouts.base')

@section('title', 'Administración · GLAMORA')

@section('shell')
    <header class="site-header admin-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>ADMINISTRACIÓN</span></span>
            </a>
            <div class="site-tools">
                @auth<button class="button button-outline menu-toggle" type="button" hidden data-menu-toggle="gestion" aria-controls="gestion" aria-expanded="false">Menú</button>@endauth
                <x-theme-toggle />
                @auth<x-logout-form />@endauth
            </div>
        </div>
    </header>
    <div class="admin-workspace container">
        @auth
            <aside class="admin-sidebar" id="gestion" data-menu>
                <nav aria-label="Gestión">
                    <section class="admin-nav-group" aria-label="Operaciones">
                        <p>Operaciones</p>
                        @can('access-admin')<x-admin-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">Panel</x-admin-link>@endcan
                        @can('ver-agenda-interna')<x-admin-link :href="route('reservaciones.index')" :active="request()->routeIs('reservaciones.*')">Reservaciones</x-admin-link>@endcan
                        @can('operar', \App\Models\Venta::class)
                            <x-admin-link :href="route('comercio.pos')" :active="request()->routeIs('comercio.pos','comercio.ventas*')">Punto de venta</x-admin-link>
                            <x-admin-link :href="route('comercio.pedidos')" :active="request()->routeIs('comercio.pedidos*')">Pedidos</x-admin-link>
                        @endcan
                    </section>
                    <section class="admin-nav-group" aria-label="Directorios">
                        <p>Directorios</p>
                        @can('viewAny', \App\Models\Cliente::class)<x-admin-link :href="route('clientes.index')" :active="request()->routeIs('clientes.*')">Clientes</x-admin-link>@endcan
                        @can('viewAny', \App\Models\Empleado::class)<x-admin-link :href="route('empleados.index')" :active="request()->routeIs('empleados.*')">Empleados</x-admin-link>@endcan
                        @can('viewAny', \App\Models\Servicio::class)<x-admin-link :href="route('servicios.index')" :active="request()->routeIs('servicios.*')">Servicios</x-admin-link>@endcan
                        @can('operar', \App\Models\Venta::class)<x-admin-link :href="route('productos.index')" :active="request()->routeIs('productos.*')">Productos</x-admin-link>@endcan
                    </section>
                    @if (!auth()->user()->can('access-admin') && auth()->user()->permite('fidelidad:administrar'))
                        <a href="{{ route('fidelidad.historial') }}">Fidelidad</a>
                    @endif
                    @can('access-admin')
                        <section class="admin-nav-group" aria-label="Administración">
                            <p>Administración</p>
                            <x-admin-link :href="route('acceso.usuarios')" :active="request()->routeIs('acceso.*')">Usuarios, roles y permisos</x-admin-link>
                            <x-admin-link :href="route('fidelidad.historial')" :active="request()->routeIs('fidelidad.historial','fidelidad.moderar')">Fidelidad</x-admin-link>
                            <x-admin-link :href="route('nominas.index')" :active="request()->routeIs('nominas.*')">Nóminas</x-admin-link>
                        </section>
                    @endcan
                </nav>
            </aside>
        @endauth
        <main class="admin-content @yield('admin-content-class')" id="contenido" tabindex="-1">
            <x-flash-messages />
            @yield('content')
        </main>
    </div>
@endsection
