@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina empleados-pagina')

@php
    $titulo = $empleado->exists ? 'Editar empleado' : 'Nuevo empleado';
    $campos = [
        ['nombre', 'Nombre', 'text', 120, 'name', $empleado->nombre],
        ['cargo', 'Cargo', 'text', 80, 'organization-title', $empleado->cargo],
        ['telefono', 'Teléfono', 'tel', 25, 'tel', $empleado->telefono],
        ['correo_contacto', 'Correo de contacto', 'email', 254, 'email', $empleado->correo_contacto],
        ['fecha_ingreso', 'Fecha de ingreso', 'date', null, 'off', $empleado->fecha_ingreso?->toDateString()],
    ];
    $primerError = array_key_first($errors->getMessages());
    $cuentaSeleccionada = old('user_id', $empleado->user_id);
@endphp

@section('title', $titulo . ' · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="empleado-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('empleados.index') }}"><span aria-hidden="true">←</span> Empleados</a>
            <h1 id="empleado-titulo">{{ $titulo }}</h1>
        </header>
        <form class="clientes-formulario" method="POST" action="{{ $empleado->exists ? route('empleados.update', $empleado) : route('empleados.store') }}">
            @csrf
            @if ($empleado->exists) @method('PUT') @endif
            @foreach ($campos as [$campo, $etiqueta, $tipo, $maximo, $autocomplete, $actual])
                @php($valor = old($campo, $actual))
                <div class="field">
                    <label for="{{ $campo }}">{{ $etiqueta }} <span class="field-help">{{ $campo === 'correo_contacto' ? 'Opcional' : 'Obligatorio' }}</span></label>
                    <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}"
                           value="{{ is_scalar($valor) ? $valor : '' }}" autocomplete="{{ $autocomplete }}"
                           @required($campo !== 'correo_contacto') @if ($maximo) maxlength="{{ $maximo }}" @endif
                           @if ($campo === $primerError) autofocus @endif
                           @if ($campo === 'telefono') inputmode="tel" pattern="{{ \App\Http\Requests\GuardarClienteRequest::PATRON_TELEFONO }}" @endif
                           @if ($campo === 'nombre') pattern="{{ \App\Http\Requests\GuardarClienteRequest::PATRON_NOMBRE }}" @endif
                           @if ($campo === 'fecha_ingreso') max="{{ today()->toDateString() }}" @endif
                           @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
                    @error($campo)
                        <span class="field-error" id="{{ $campo }}-error">{{ $message }}</span>
                    @enderror
                </div>
            @endforeach
            <div class="field">
                <label for="estado">Estado laboral <span class="field-help">Obligatorio</span></label>
                <select class="control" id="estado" name="estado" required
                        @if ($primerError === 'estado') autofocus @endif
                        @error('estado') aria-invalid="true" aria-describedby="estado-error" @enderror>
                    @foreach ($estados as $estado)
                        <option value="{{ $estado }}" @selected(old('estado', $empleado->estado) === $estado)>{{ ucfirst($estado) }}</option>
                    @endforeach
                </select>
                @error('estado')<span class="field-error" id="estado-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="user_id">Cuenta de acceso <span class="field-help">Opcional</span></label>
                <select class="control" id="user_id" name="user_id"
                        @if ($primerError === 'user_id') autofocus @endif
                        @error('user_id') aria-invalid="true" aria-describedby="cuenta-error" @enderror>
                    <option value="">Sin cuenta vinculada</option>
                    @foreach ($cuentas as $cuenta)
                        <option value="{{ $cuenta->id }}" @selected(is_scalar($cuentaSeleccionada) && (string) $cuenta->id === (string) $cuentaSeleccionada)>{{ $cuenta->email }}</option>
                    @endforeach
                </select>
                @error('user_id')<span class="field-error" id="cuenta-error">{{ $message }}</span>@enderror
            </div>
            <div class="clientes-acciones">
                <button class="button button-primary" type="submit">Guardar {{ $empleado->exists ? 'cambios' : 'empleado' }}</button>
                <a class="button button-outline" href="{{ $empleado->exists ? route('empleados.show', $empleado) : route('empleados.index') }}">Cancelar</a>
            </div>
        </form>
    </section>
@endsection
