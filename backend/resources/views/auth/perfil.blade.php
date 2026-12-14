@extends('layouts.public')
@section('title', 'Mi perfil · GLAMORA')
@section('content')
<div class="container page-wrap perfil-cliente">
    <form class="perfil-panel" method="POST" enctype="multipart/form-data" action="{{ route('perfil.actualizar') }}">
        @csrf @method('PUT')
        <section class="perfil-identidad">
            <p class="eyebrow">Mi perfil</p>
            @include('auth.avatar')
            <h1>{{ auth()->user()->name }}</h1>
            <label class="button perfil-subir">
                {{ $conFoto ? 'Cambiar foto' : 'Subir foto' }}
                <input class="sr-only" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
            </label>
            <small>JPG, PNG o WebP · Máximo 2 MB</small>
            @if($conFoto)<label><input type="checkbox" name="quitar_foto" value="1"> Quitar mi foto</label>@endif
            @error('foto')<p role="alert">{{ $message }}</p>@enderror
        </section>
        <section class="acceso-form perfil-datos">
        <h2>Datos personales</h2>
        <label class="field">Nombre de cuenta
            <input class="control" name="nombre" autocomplete="name" maxlength="120" value="{{ old('nombre', auth()->user()->name) }}" required>
        </label>
        @error('nombre')<p role="alert">{{ $message }}</p>@enderror
        @if($telefono !== null)
            <label class="field">Teléfono
                <input class="control" type="tel" name="telefono" autocomplete="tel" maxlength="25" value="{{ old('telefono', $telefono) }}" required>
            </label>
            @error('telefono')<p role="alert">{{ $message }}</p>@enderror
        @endif
        <p class="perfil-correo">Correo de acceso<br><strong>{{ auth()->user()->email }}</strong></p>
        <button class="button button-primary">Guardar cambios</button>
        </section>
    </form>
</div>
<script>
    const archivo = document.querySelector('[name="foto"]');
    archivo.addEventListener('change', () => {
        const foto = archivo.files[0];
        if (!foto || foto.size > 2097152 || !['image/jpeg','image/png','image/webp'].includes(foto.type)) return;
        const imagen = new Image();
        imagen.alt = 'Vista previa';
        imagen.src = URL.createObjectURL(foto);
        imagen.onload = () => URL.revokeObjectURL(imagen.src);
        document.querySelector('.perfil-avatar').replaceChildren(imagen);
        const quitar = document.querySelector('[name="quitar_foto"]');
        if (quitar) quitar.checked = false;
    });
</script>
@endsection
