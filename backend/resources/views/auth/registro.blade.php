@extends('layouts.public')
@section('title', 'Crear cuenta · GLAMORA')
@section('content')
<section class="container login-section">
    <div class="login-card">
        <div class="login-copy">
            <p class="eyebrow">Mi GLAMORA</p>
            <h1>Crear cuenta</h1>
            <p>Reserva tus servicios y recoge tus pedidos en el salón.</p>
            <form class="login-form" method="POST" action="{{ route('registro.store') }}">
                @csrf
                @foreach ([
                    ['nombre', 'Nombre completo', 'text', 'name', 120],
                    ['telefono', 'Teléfono', 'tel', 'tel', 25],
                    ['fecha_nacimiento', 'Fecha de nacimiento (opcional)', 'date', 'bday', null],
                    ['email', 'Correo electrónico', 'email', 'email', 254],
                    ['password', 'Contraseña (mínimo 5 caracteres)', 'password', 'new-password', 72],
                    ['password_confirmation', 'Confirmar contraseña', 'password', 'new-password', 72],
                ] as [$campo, $etiqueta, $tipo, $autocompletar, $maximo])
                    <div class="field">
                        <label for="{{ $campo }}">{{ $etiqueta }}</label>
                        <input class="control" id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}"
                            autocomplete="{{ $autocompletar }}"
                            @if ($tipo === 'date') max="{{ today()->toDateString() }}"
                            @else maxlength="{{ $maximo }}" required @endif
                            @if ($tipo === 'password') minlength="{{ \App\Rules\ClaveNueva::MINIMO }}"
                            @elseif (is_string(old($campo))) value="{{ old($campo) }}" @endif
                            @error($campo) aria-invalid="true" aria-describedby="{{ $campo }}-error" @enderror>
                        @error($campo)<span id="{{ $campo }}-error" class="field-error">{{ $message }}</span>@enderror
                        @if ($tipo === 'date')
                            <small>Indica tu fecha para acceder a la cortesía de cumpleaños durante tu mes.</small>
                        @endif
                    </div>
                @endforeach
                <button class="button button-primary">Crear mi cuenta</button>
            </form>
            <p>¿Ya tienes cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
        </div>
        <figure class="login-photo">
            <img src="{{ asset('recepcion.jpg') }}" alt="Recepción conceptual de GLAMORA">
        </figure>
    </div>
</section>
@endsection
