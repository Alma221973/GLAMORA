@extends('acceso.base')
@section('titulo', $usuario->exists ? 'Editar usuario' : 'Crear usuario')
@section('panel')
<form class="card acceso-form" method="POST" action="{{ $usuario->exists ? route('acceso.actualizar', $usuario) : route('acceso.guardar') }}">
    @csrf
    @if($usuario->exists) @method('PUT') @endif
    @if ($usuario->exists)
        <p class="field-help">Si cambias el correo, el rol, el estado o la contraseña, la cuenta deberá volver a iniciar sesión en la API.</p>
    @endif
    <div class="acceso-grid">
        <label class="field">Nombre<input name="name" class="control" maxlength="120" required value="{{ old('name', $usuario->name) }}"></label>
        <label class="field">Correo electrónico<input type="email" name="email" class="control" required maxlength="254" value="{{ old('email', $usuario->email) }}"></label>
        <label class="field">Rol<select class="control" name="rol_id" required>
            <option value="">Selecciona un rol</option>
            @foreach($roles as $rol)
                <option value="{{ $rol->id }}" @selected(old('rol_id', $usuario->rol_id) == $rol->id)>{{ $rol->nombre }}{{ $rol->activo ? '' : ' (inactivo)' }}</option>
            @endforeach
        </select></label>
        @include('acceso.estado', ['activo' => $usuario->activo])
    </div>
    <div><h2>{{ $usuario->exists ? 'Cambiar contraseña' : 'Contraseña' }}</h2>
        <p>Mínimo 5 caracteres. {{ $usuario->exists ? 'Deja ambos campos vacíos para conservar la actual.' : '' }}</p>
    </div>
    <div class="acceso-grid">
        @foreach(['password' => 'Nueva contraseña', 'password_confirmation' => 'Confirmar contraseña'] as $campo => $texto)
            <label class="field">{{ $texto }}<input type="password" name="{{ $campo }}" class="control" minlength="5" maxlength="72" autocomplete="new-password" @required(!$usuario->exists)></label>
        @endforeach
    </div>
    <div class="clientes-acciones">
        <button class="button button-primary">Guardar usuario</button>
        <a class="button button-outline" href="{{ route('acceso.usuarios') }}">Cancelar</a>
    </div>
</form>
@endsection
