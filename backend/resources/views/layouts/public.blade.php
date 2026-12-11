@extends('layouts.base')

@section('shell')
    <header class="site-header">
        <div class="container header-row">
            <a class="brand-lockup" href="{{ route('home') }}">
                <x-brand-leaves />
                <span class="wordmark">GLAMORA<span>SALÓN DE BELLEZA</span></span>
            </a>
            <nav aria-label="Principal">
                <a href="{{ url('/') }}">Inicio</a>
                <a href="{{ url('/#experiencia') }}">La experiencia</a>
            </nav>
            <x-theme-toggle />
        </div>
    </header>
    <main id="contenido" tabindex="-1">@yield('content')</main>
    <footer class="site-footer">
        <div class="container footer-row">
            <a class="wordmark" href="{{ url('/') }}">GLAMORA</a>
            <span>Salón de belleza</span>
        </div>
    </footer>
@endsection
