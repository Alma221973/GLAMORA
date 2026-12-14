@extends('acceso.base')
@section('titulo', 'Roles y permisos')
@section('accion')
<a class="button button-primary" href="{{ route('acceso.roles.crear') }}">+ Crear rol personalizado</a>
@endsection
@section('panel')
@foreach ([true, false] as $sistema)
<section class="acceso-form" aria-labelledby="roles-{{ $sistema ? 'sistema' : 'personalizados' }}">
    <header>
        <h2 id="roles-{{ $sistema ? 'sistema' : 'personalizados' }}">{{ $sistema ? 'Roles del sistema' : 'Roles personalizados' }}</h2>
        <p class="field-help">{{ $sistema
            ? 'Perfiles base de GLAMORA. Consulta qué puede hacer cada uno. La aplicación protege sus permisos porque definen accesos esenciales.'
            : 'Crea un perfil cuando alguien necesite un conjunto distinto de permisos.' }}</p>
    </header>
    <div class="acceso-grid">
    @forelse($roles->filter(fn ($rol) => (bool) $rol->es_sistema === $sistema) as $rol)
        <article class="card acceso-rol">
            <span class="eyebrow">{{ $rol->es_sistema ? 'Sistema' : 'Personalizado' }} · {{ $rol->activo ? 'Activo' : 'Inactivo' }}</span>
            <h2>{{ str_replace('_', ' / ', $rol->nombre) }}</h2>
            @if($rol->descripcion)<p>{{ $rol->descripcion }}</p>@endif
            <span>{{ $rol->usuarios_count }} {{ $rol->usuarios_count === 1 ? 'cuenta' : 'cuentas' }}</span>
            <a class="link-accion" href="{{ route('acceso.roles.show', $rol) }}">Consultar</a>
        </article>
    @empty
        <p class="card">Todavía no hay roles en esta sección.</p>
    @endforelse
    </div>
</section>
@endforeach
@endsection
