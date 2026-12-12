@extends('acceso.base')
@section('titulo', $rol->es_sistema ? 'Permisos del sistema' : ($rol->exists ? 'Editar rol' : 'Crear rol'))
@section('panel')
@php($efectivos = $rol->exists ? $rol->permisos() : [])
@if($rol->es_sistema)
    <article class="card">
        <h2>{{ $rol->nombre }}</h2>
        <p>{{ match($rol->nombre) {
            'administrador' => 'Gestión completa, incluidas nóminas y seguridad.',
            'cliente' => 'Solo sus citas, pedidos, beneficios y reseñas de servicios recibidos.',
            'empleado' => 'Agenda asignada y catálogo activo.',
            default => 'Atención al cliente, agenda y caja con acceso a sus propias ventas.',
        } }}</p>
    </article>
@else
<form method="POST" class="acceso-form" action="{{ $rol->exists ? route('acceso.roles.actualizar', $rol) : route('acceso.roles.guardar') }}">
    @csrf
    @if($rol->exists) @method('PUT') @endif
    <div class="card acceso-grid">
        <label class="field">Nombre del rol<input class="control" name="nombre" maxlength="80" required value="{{ old('nombre', $rol->nombre) }}"></label>
        @include('acceso.estado', ['activo' => $rol->activo])
        <label class="field acceso-ancho">Descripción opcional<input class="control" name="descripcion" maxlength="255" value="{{ old('descripcion', $rol->descripcion) }}"></label>
    </div>
    <div><h2>Permisos por módulo</h2><p>Las acciones incluyen las consultas necesarias. Aplicar beneficios o administrar ventas también habilita la caja.</p></div>
    <div class="acceso-grid">
        @foreach(config('permisos.grupos') as $grupo => $opciones)
            <fieldset class="card acceso-opciones"><legend>{{ $grupo }}</legend>
                @foreach($opciones as $codigo => $etiqueta)
                    <label><input type="checkbox" name="permisos[]" value="{{ $codigo }}"
                        @checked(in_array($codigo, (array) old('permisos', session()->hasOldInput() ? [] : $seleccion), true))>
                        {{ $etiqueta }}</label>
                @endforeach
            </fieldset>
        @endforeach
    </div>
    <div class="clientes-acciones">
        <button class="button button-primary">Guardar rol</button>
        <a class="button button-outline" href="{{ route('acceso.roles') }}">Cancelar</a>
    </div>
</form>
@endif
@if($rol->exists)
    <section class="card">
        <h2>Permisos guardados</h2>
        @if(!$rol->activo)<p>Este rol está inactivo. Sus cuentas tienen el acceso bloqueado.</p>@endif
        <div class="acceso-tabs">
            @forelse($efectivos as $permiso)<span class="acceso-estado">{{ $permiso }}</span>@empty Sin permisos asignados. @endforelse
        </div>
    </section>
    @unless($rol->es_sistema)
        <details><summary>Archivar rol</summary>
            <form method="POST" action="{{ route('acceso.roles.eliminar', $rol) }}">
                @csrf @method('DELETE')
                <p>Solo se pueden archivar roles sin cuentas asociadas.</p>
                <button class="button button-outline">Confirmar archivo de {{ $rol->nombre }}</button>
            </form>
        </details>
    @endunless
@endif
@endsection
