@extends('acceso.base')
@section('titulo', 'Roles y permisos')
@section('accion')
<a class="button button-primary" href="{{ route('acceso.roles.crear') }}">+ Crear rol</a>
@endsection
@section('panel')
<div class="acceso-grid">
    @foreach($roles as $rol)
        <article class="card acceso-rol">
            <span class="eyebrow">{{ $rol->es_sistema ? 'Sistema' : 'Personalizado' }} · {{ $rol->activo ? 'Activo' : 'Inactivo' }}</span>
            <h2>{{ str_replace('_', ' / ', $rol->nombre) }}</h2>
            @if($rol->descripcion)<p>{{ $rol->descripcion }}</p>@endif
            <span>{{ $rol->usuarios_count }} cuentas</span>
            <a class="link-accion" href="{{ route('acceso.roles.editar', $rol) }}">{{ $rol->es_sistema ? 'Consultar permisos' : 'Editar permisos' }} →</a>
        </article>
    @endforeach
</div>
@endsection
