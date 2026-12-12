@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina servicios-pagina')
@php
    $titulo = $servicio->exists ? 'Editar servicio' : 'Nuevo servicio';
    $campos = [
        ['nombre', 'Nombre', 120, null, null, null],
        ['categoria', 'Categoría', 80, null, null, null],
        ['precio', 'Precio (L)', null, '0.01', '99999999.99', '0.01'],
        ['duracion_minutos', 'Duración (minutos)', null, '1', '720', '1'],
    ];
    $primerError = array_key_first($errors->getMessages());
    $descripcion = old('descripcion', $servicio->descripcion);
@endphp
@section('title', $titulo . ' · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="servicio-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('servicios.index') }}">← Servicios</a>
            <h1 id="servicio-titulo">{{ $titulo }}</h1>
        </header>
        <form class="clientes-formulario" method="post" enctype="multipart/form-data" action="{{ $servicio->exists ? route('servicios.update', $servicio) : route('servicios.store') }}">
            @csrf
            @if ($servicio->exists) @method('PUT') @endif
            @foreach ($campos as [$campo, $etiqueta, $longitud, $minimo, $maximo, $paso])
                @php($valor = old($campo, $servicio->$campo))
                <div class="field">
                    <label for="{{ $campo }}">{{ $etiqueta }}</label>
                    <input class="control" id="{{ $campo }}" name="{{ $campo }}" required
                           @if ($longitud) type="text" maxlength="{{ $longitud }}"
                           @else type="number" min="{{ $minimo }}" max="{{ $maximo }}" step="{{ $paso }}" @endif
                           value="{{ is_scalar($valor) ? $valor : '' }}" @if ($primerError === $campo) autofocus @endif
                           @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
                    @error($campo)<span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>@enderror
                </div>
            @endforeach
            <div class="field servicio-campo-ancho">
                <label for="descripcion">Descripción</label>
                <textarea class="control" id="descripcion" name="descripcion" rows="4" maxlength="2000" required
                          @error('descripcion') aria-invalid="true" aria-describedby="descripcion-error" @enderror>{{ is_scalar($descripcion) ? $descripcion : '' }}</textarea>
                @error('descripcion')<span class="field-error" id="descripcion-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="estado">Estado</label>
                <select class="control" id="estado" name="estado" required
                        @error('estado') aria-invalid="true" aria-describedby="estado-error" @enderror>
                    @foreach (\App\Models\Servicio::ESTADOS as $estado)
                        <option value="{{ $estado }}" @selected(old('estado', $servicio->estado) === $estado)>{{ ucfirst($estado) }}</option>
                    @endforeach
                </select>
                @error('estado')<span class="field-error" id="estado-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="imagen">Imagen <span class="field-help">Opcional</span></label>
                <input class="control" id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp"
                       aria-describedby="imagen-ayuda @error('imagen') imagen-error @enderror" @error('imagen') aria-invalid="true" @enderror>
                <small class="field-help" id="imagen-ayuda">JPEG, PNG o WebP, hasta 3 MB y 4000 × 4000 px.</small>
                @error('imagen')<span class="field-error" id="imagen-error">{{ $message }}</span>@enderror
            </div>
            <div class="clientes-acciones">
                <button class="button button-primary" type="submit">{{ $servicio->exists ? 'Guardar cambios' : 'Guardar servicio' }}</button>
                <a class="button button-outline" href="{{ $servicio->exists ? route('servicios.show', $servicio) : route('servicios.index') }}">Cancelar</a>
            </div>
        </form>
    </section>
@endsection
