@extends('layouts.admin')

@section('content')
    <section class="card admin-welcome" aria-labelledby="dashboard-title">
        <p class="eyebrow">Administración</p>
        <h1 id="dashboard-title">Panel administrativo</h1>
        <p>Hola, {{ auth()->user()->name }}. Has iniciado sesión como administrador.</p>
        <a class="button button-outline" href="{{ route('home') }}">Volver a la portada</a>
    </section>
@endsection
