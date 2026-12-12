@extends('layouts.base')

@section('title', 'Administración · GLAMORA')

@section('shell')
    <header class="site-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>ADMINISTRACIÓN</span></span>
            </a>
            @can('viewAny', \App\Models\Cliente::class)
                <nav aria-label="Gestión">
                    <a href="{{ route('clientes.index') }}">Clientes</a>
                    @can('viewAny', \App\Models\Empleado::class)
                        <a href="{{ route('empleados.index') }}">Empleados</a>
                    @endcan
                </nav>
            @endcan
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
