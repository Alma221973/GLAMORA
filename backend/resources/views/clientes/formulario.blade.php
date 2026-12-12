@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina')

@php
    $titulo = $cliente->exists ? 'Editar cliente' : 'Nuevo cliente';
    $primerError = array_key_first($errors->getMessages());
    $patrones = [
        'nombre' => [\App\Http\Requests\GuardarClienteRequest::PATRON_NOMBRE, \App\Http\Requests\GuardarClienteRequest::ERROR_NOMBRE],
        'telefono' => [\App\Http\Requests\GuardarClienteRequest::PATRON_TELEFONO, \App\Http\Requests\GuardarClienteRequest::ERROR_TELEFONO],
    ];
    $campos = [
        ['nombre', 'Nombre', 'text', 120, 'name', $cliente->nombre],
        ['telefono', 'Teléfono', 'tel', 25, 'tel', $cliente->telefono],
        ['correo_contacto', 'Correo de contacto', 'email', 254, 'email', $cliente->correo_contacto],
        ['fecha_nacimiento', 'Fecha de nacimiento', 'date', null, 'bday', $cliente->fecha_nacimiento?->format('Y-m-d')],
    ];
@endphp

@section('title', $titulo . ' · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="cliente-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('clientes.index') }}"><span aria-hidden="true">←</span> Clientes</a>
            <div class="clientes-identidad">
                <span class="clientes-inicial"><x-brand-leaves /></span>
                <div>
                    <p class="clientes-ceja">Datos de contacto</p>
                    <h1 id="cliente-titulo">{{ $titulo }}</h1>
                </div>
            </div>
        </header>
        <form class="clientes-formulario" data-validacion-clientes method="POST" action="{{ $cliente->exists ? route('clientes.update', $cliente) : route('clientes.store') }}">
            @csrf
            @if ($cliente->exists)
                @method('PUT')
            @endif
            @foreach ($campos as [$campo, $etiqueta, $tipo, $maximo, $autocomplete, $actual])
                @php
                    $valor = old($campo, $actual);
                    $requerido = isset($patrones[$campo]);
                @endphp
                <div class="field">
                    <label for="{{ $campo }}">{{ $etiqueta }} <span class="field-help">{{ $requerido ? 'Obligatorio' : 'Opcional' }}</span></label>
                    <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}"
                           value="{{ is_scalar($valor) ? $valor : '' }}" autocomplete="{{ $autocomplete }}"
                           @required($requerido) @if ($maximo) maxlength="{{ $maximo }}" @endif
                           @if ($campo === $primerError) autofocus @endif
                           @if ($requerido) pattern="{{ $patrones[$campo][0] }}" data-error-formato="{{ $patrones[$campo][1] }}" @endif
                           @if ($campo === 'telefono') inputmode="tel" @endif
                           @if ($campo === 'fecha_nacimiento') max="{{ today()->toDateString() }}" @endif
                           @error($campo) aria-invalid="true" @enderror
                           aria-describedby="{{ $campo }}-error">
                    <span class="field-error" id="{{ $campo }}-error" @if (! $errors->has($campo)) hidden @endif>{{ $errors->first($campo) }}</span>
                </div>
            @endforeach
            <div class="clientes-acciones">
                <button class="button button-primary" type="submit">{{ $cliente->exists ? 'Guardar cambios' : 'Guardar cliente' }}</button>
                <a class="button button-outline" href="{{ $cliente->exists ? route('clientes.show', $cliente) : route('clientes.index') }}">Cancelar</a>
            </div>
        </form>
    </section>
    <script src="{{ asset('validacion-clientes.js') }}" defer></script>
@endsection
