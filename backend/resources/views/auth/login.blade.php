@extends('layouts.public')

@section('title', 'Iniciar sesión · GLAMORA')

@section('content')
    <section class="container login-section" aria-labelledby="login-title">
        <div class="login-card">
            <div class="login-copy">
                <x-brand-leaves />
                <h1 id="login-title">Iniciar sesión</h1>
                <p>Consulta tus citas, pedidos y beneficios desde tu cuenta de GLAMORA.</p>

                <form class="login-form" method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="field">
                        <label for="email">Correo electrónico</label>
                        <input class="control" id="email" name="email" type="email"
                               value="{{ old('email') }}" autocomplete="username" maxlength="255" required
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                            <span class="field-error" id="email-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">Contraseña</label>
                        <div class="password-control">
                            <input class="control" id="password" name="password" type="password"
                               autocomplete="current-password" maxlength="1024" required
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button class="button button-outline" type="button" data-password="password" aria-controls="password" hidden>Mostrar</button>
                        </div>
                        @error('password')
                            <span class="field-error" id="password-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <button class="button button-primary" type="submit">Ingresar <span aria-hidden="true">→</span></button>
                </form>
                <p>¿Primera visita? <a href="{{ route('registro') }}">Crear cuenta de cliente</a></p>
            </div>
            <figure class="login-photo">
                <img src="{{ asset('recepcion.jpg') }}" width="1536" height="1024" alt="">
                <figcaption>Ilustración conceptual de la recepción</figcaption>
            </figure>
        </div>
    </section>
@endsection
