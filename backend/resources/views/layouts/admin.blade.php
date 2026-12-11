@extends('layouts.base')

@section('title', 'Administración · GLAMORA')

@section('shell')
    <header class="site-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>ADMINISTRACIÓN</span></span>
            </a>
            <x-theme-toggle />
            @auth
                <x-logout-form />
            @endauth
        </div>
    </header>
    <main class="container admin-content" id="contenido" tabindex="-1">
        @yield('content')
    </main>
@endsection
