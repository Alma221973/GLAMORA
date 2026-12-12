@extends('acceso.base')
@section('titulo', 'Usuarios, roles y permisos')
@section('accion')
<a class="button button-primary" href="{{ route('acceso.crear') }}">+ Crear usuario</a>
@endsection
@section('panel')
<form class="acceso-filtros" action="{{ route('acceso.usuarios') }}">
    <label class="field">Buscar<input class="control" name="q" type="search" placeholder="Nombre o correo" value="{{ request('q') }}"></label>
    <label class="field">Rol<select class="control" name="rol_id">
        <option value="">Todos los roles</option>
        @foreach($roles as $rol)<option value="{{ $rol->id }}" @selected(request('rol_id') == $rol->id)>{{ $rol->nombre }}</option>@endforeach
    </select></label>
    <label class="field">Estado<select class="control" name="activo">
        <option value="">Todos</option>
        <option value="1" @selected(request('activo') === '1')>Activo</option>
        <option value="0" @selected(request('activo') === '0')>Inactivo</option>
    </select></label>
    <button class="button button-primary">Buscar</button>
    <a class="button button-outline" href="{{ route('acceso.usuarios') }}">Limpiar</a>
</form>
<div class="card acceso-lista">
    @forelse($usuarios as $cuenta)
        <article class="acceso-fila">
            <div><strong>{{ $cuenta->name }}</strong><small>{{ $cuenta->email }}</small></div>
            <span>{{ $cuenta->rol?->nombre }}</span>
            <span class="acceso-estado">{{ !$cuenta->activo ? 'Inactivo' : ($cuenta->habilitado() ? 'Activo' : 'Rol inactivo') }}</span>
            <a class="button button-outline" href="{{ route('acceso.editar', $cuenta) }}" aria-label="Editar a {{ $cuenta->name }}">Editar</a>
        </article>
    @empty
        <p>Sin coincidencias. Prueba otro nombre o limpia los filtros.</p>
    @endforelse
</div>
<div class="clientes-pie-listado"><span>{{ $usuarios->total() }} cuentas</span>{{ $usuarios->onEachSide(1)->links('clientes.paginacion') }}</div>
@endsection
