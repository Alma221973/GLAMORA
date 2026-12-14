@extends('layouts.base')

@section('title', 'Administración · GLAMORA')

@section('shell')
    <header class="site-header admin-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route(auth()->user()?->can('trabajo') ? 'trabajo' : 'home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>ADMINISTRACIÓN</span></span>
            </a>
            <div class="site-tools">

                <x-theme-toggle />
                @auth<x-logout-form />@endauth
            </div>
        </div>
    </header>
    <div class="admin-workspace container">
        @auth
            <button class="button button-outline menu-toggle admin-plegar" type="button" hidden data-menu-toggle="gestion" aria-controls="gestion" aria-expanded="false"><svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2" y="4" width="20" height="16" rx="3"/><path d="M9 4v16m4-11 3 3-3 3"/></svg></button>
            <aside class="admin-sidebar" id="gestion" data-menu>
                <nav aria-label="Gestión">
                    <section class="admin-nav-group" aria-label="Operaciones">
                        <h2>Operaciones</h2>
                        @can('trabajo')<x-admin-link :href="route('trabajo')" :active="request()->routeIs('trabajo', 'admin.dashboard')">Mi trabajo</x-admin-link>@endcan
                        @can('ver-agenda-interna')<x-admin-link :href="route('reservaciones.index')" :active="request()->routeIs('reservaciones.*')">Reservaciones</x-admin-link>@endcan
                        @can('operar', \App\Models\Venta::class)
                            <x-admin-link :href="route('comercio.pos')" :active="request()->routeIs('comercio.pos')">Punto de venta</x-admin-link>
                            <x-admin-link :href="route('comercio.ventas')" :active="request()->routeIs('comercio.ventas*')">Ventas</x-admin-link>
                            <x-admin-link :href="route('comercio.pedidos')" :active="request()->routeIs('comercio.pedidos*')">Pedidos</x-admin-link>
                        @endcan
                    </section>
                    <section class="admin-nav-group" aria-label="Directorios">
                        <h2>Directorios</h2>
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
                            <h2>Administración</h2>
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
