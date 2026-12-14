@extends('acceso.base')
@section('titulo', ($consulta ?? false) ? 'Ficha del rol' : ($rol->exists ? 'Editar rol' : 'Crear rol'))
@section('panel')

@if($consulta ?? false)
    <article class="card">
        <h2>{{ $rol->nombre }}</h2>
        <p>{{ $rol->es_sistema ? 'Rol del sistema' : 'Rol personalizado' }} · {{ $rol->activo ? 'Activo' : 'Inactivo' }} · {{ $rol->usuarios_count }} {{ $rol->usuarios_count === 1 ? 'cuenta' : 'cuentas' }}</p>
        @if($rol->es_sistema)
            <p>{{ match($rol->nombre) {
            'administrador' => 'Gestión completa, incluidas nóminas y seguridad.',
            'cliente' => 'Solo sus citas, pedidos, beneficios y reseñas de servicios recibidos.',
            'empleado' => 'Agenda asignada y catálogo activo.',
            default => 'Atención al cliente, agenda y caja con acceso a sus propias ventas.',
        } }}</p>
        @elseif($rol->descripcion)
            <p>{{ $rol->descripcion }}</p>
        @endif
        <div class="clientes-acciones">
            <a class="clientes-volver" href="{{ route('acceso.roles') }}">← Roles y permisos</a>
        </div>
        <p class="field-help">Este perfil tiene permisos fijos. Si una cuenta del personal necesita otros accesos, crea un rol personalizado y asígnaselo desde Usuarios.</p>
    </article>
@else
<form id="guardar-rol" method="POST" class="acceso-form" action="{{ $rol->exists ? route('acceso.roles.actualizar', $rol) : route('acceso.roles.guardar') }}">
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
</form>
<div class="clientes-acciones">
    <button class="button button-primary" type="submit" form="guardar-rol">{{ $rol->exists ? 'Guardar cambios' : 'Guardar rol' }}</button>
    @if($rol->exists && $rol->usuarios_count === 0)
        <form method="POST" action="{{ route('acceso.roles.eliminar', $rol) }}" onsubmit="return confirm('¿Eliminar este rol del listado?')">
            @csrf @method('DELETE')
            <button type="submit" class="button button-outline">Eliminar rol</button>
        </form>
    @endif
    <a class="button button-outline" href="{{ route('acceso.roles') }}">Volver a roles</a>
</div>
@if($rol->exists && $rol->usuarios_count)
    <p class="field-help">Para eliminar este rol, reasigna primero sus cuentas desde Usuarios.</p>
@endif
@endif
@if($consulta ?? false)
    <section class="card">
        <h2>Permisos guardados</h2>
        @if(!$rol->activo)<p>Este rol está inactivo. Sus cuentas tienen el acceso bloqueado.</p>@endif
        @if($rol->es_sistema)
            <p>El alcance de estos permisos depende del rol descrito arriba.</p>
        @endif
        @php
            $etiquetas = [
                'empleados:escribir' => 'Crear y editar fichas de empleados',
                'servicios:escribir' => 'Crear y editar servicios',
                'comercio:catalogo' => 'Consultar catálogo de productos',
                'comercio:leer' => 'Consultar pedidos y ventas según el rol',
                'comercio:pedir' => 'Realizar pedidos propios',
                'nominas:administrar' => 'Administrar nóminas y salarios',
                'fidelidad:propia' => 'Consultar beneficios propios y valorar servicios recibidos',
            ] + array_merge(...array_values(config('permisos.grupos')));
            if ($rol->es_sistema && in_array($rol->nombre, ['cliente', 'empleado'], true)) {
                $etiquetas['reservaciones:leer'] = $rol->nombre === 'cliente' ? 'Consultar citas propias' : 'Consultar agenda asignada';
                $etiquetas['reservaciones:escribir'] = 'Gestionar citas propias';
            }
        @endphp
        <ul class="acceso-permisos">
            @forelse($rol->permisos() as $permiso)
                <li>{{ $etiquetas[$permiso] ?? $permiso }}</li>
            @empty
                <li>Sin permisos asignados.</li>
            @endforelse
        </ul>
    </section>
@endif
@endsection
