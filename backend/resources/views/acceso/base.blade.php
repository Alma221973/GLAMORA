@extends('layouts.admin')
@section('title', 'Usuarios, roles y permisos · GLAMORA')
@section('content')
<section class="acceso">
    <header class="page-hero">
        <div><p class="eyebrow"><span></span>Seguridad</p><h1>@yield('titulo')</h1></div>
        @yield('accion')
    </header>
    <nav class="acceso-tabs" aria-label="Seguridad">
        @foreach (['usuarios' => 'Usuarios', 'roles' => 'Roles y permisos', 'historial' => 'Historial de seguridad'] as $clave => $texto)
            <a href="{{ route('acceso.'.$clave) }}" @if(request()->routeIs('acceso.'.$clave.'*') || ($clave === 'usuarios' && request()->routeIs('acceso.crear','acceso.editar'))) aria-current="page" @endif>{{ $texto }}</a>
        @endforeach
    </nav>
    @if($errors->any())
        <div role="alert" class="notice notice-error">
            @foreach($errors->all() as $mensaje)<div>{{ $mensaje }}</div>@endforeach
        </div>
    @endif
    @if(session('exito'))
        <p class="notice" role="status">{{ session('exito') }}</p>
    @endif
    @yield('panel')
</section>
@endsection
