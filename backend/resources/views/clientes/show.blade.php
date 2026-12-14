@extends('layouts.admin')
@section('admin-content-class', 'clientes-pagina')

@section('title', 'Ficha de cliente · GLAMORA')

@section('content')
    <section class="card clientes-ficha" aria-labelledby="cliente-titulo">
        <header class="clientes-ficha-cabecera">
            <a class="clientes-volver" href="{{ route('clientes.index') }}"><span aria-hidden="true">←</span> Clientes</a>
            <div class="clientes-identidad">
                @include('clientes.avatar')
                <div>
                    <p class="clientes-ceja">Ficha de cliente</p>
                    <h1 id="cliente-titulo">{{ $cliente->nombre }} <small class="referencia">{{ $cliente->referencia() }}</small></h1>
                </div>
            </div>
        </header>
        <nav class="clientes-acciones ficha-historial" aria-label="Actividad del cliente">
            @can('ver-agenda-interna')
                <a class="button button-outline" href="{{ route('reservaciones.index', ['q'=>$cliente->referencia()]) }}">Citas</a>
            @endcan
            @can('operar', \App\Models\Venta::class)
                <a class="button button-outline" href="{{ route('comercio.pedidos', ['q'=>$cliente->referencia()]) }}">Pedidos</a>
                <a class="button button-outline" href="{{ route('comercio.ventas', ['q'=>$cliente->referencia()]) }}">Ventas</a>
            @endcan
        </nav>
        <dl class="clientes-datos">
            <div><dt>Teléfono</dt><dd>{{ $cliente->telefono ?? 'Sin registrar' }}</dd></div>
            <div><dt>Correo de contacto</dt><dd>{{ $cliente->correo_contacto ?? 'Sin registrar' }}</dd></div>
            <div><dt>Cumpleaños</dt><dd>{{ $cliente->fecha_nacimiento?->format('d/m/Y') ?? 'Sin registrar' }}</dd></div>
            <div>
                <dt>Acceso en línea</dt>
                <dd>{{ $cliente->usuario?->habilitado() ? 'Activo' : ($cliente->user_id ? 'Inactivo' : 'Sin acceso en línea') }}</dd>
            </div>
        </dl>
        <div class="clientes-acciones">
            @can('update', $cliente)
                <a class="button button-primary" href="{{ route('clientes.edit', $cliente) }}">Editar cliente</a>
            @endcan
            @can('delete', $cliente)
                <form method="POST" action="{{ route('clientes.destroy', $cliente) }}" onsubmit="return confirm('¿Confirmar eliminación? Podrás recuperar esta ficha en la papelera.')">
                    @csrf @method('DELETE')
                    <button class="button button-outline ficha-borrar">Eliminar cliente</button>
                </form>
            @endcan
        </div>
        @can('operar', \App\Models\Reservacion::class)
            @if (! $cliente->user_id)
                @can('update', $cliente)
                    <details class="ficha-vinculo" @if(old('crear_acceso')) open @endif>
                        <summary>Crear acceso para compras y reservas en línea</summary>
                        @if(old('crear_acceso'))
                            @include('reservaciones.mensajes')
                        @endif
                        <form class="reserva-formulario" method="POST" action="{{ route('reservaciones.vincular-cliente', $cliente) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="crear_acceso" value="1">
                            <label class="field">Correo de acceso <input class="control" name="correo" type="email" maxlength="254" required value="{{ old('crear_acceso') ? old('correo') : $cliente->correo_contacto }}"></label>
                            <label class="field">Contraseña <input class="control" name="password" type="password" autocomplete="new-password" required></label>
                            <label class="field">Confirmar contraseña <input class="control" name="password_confirmation" type="password" autocomplete="new-password" required></label>
                            <label><input type="checkbox" name="titularidad_confirmada" value="1" required> Verifiqué que el correo pertenece a la clienta.</label>
                            <button class="button button-primary">Crear acceso</button>
                        </form>
                    </details>
                @endcan
                <details class="ficha-vinculo" @if($errors->any() && ! old('crear_acceso')) open @endif>
                    <summary>Vincular cuenta existente</summary>
                    @if(! old('crear_acceso'))
                        @include('reservaciones.mensajes')
                    @endif
                    <form class="reserva-formulario" method="POST" action="{{ route('reservaciones.vincular-cliente', $cliente) }}">
                        @csrf @method('PATCH')
                        <label class="field">Correo de la cuenta <input class="control" name="correo" type="email" maxlength="254" required value="{{ old('correo', $cliente->correo_contacto) }}"></label>
                        <label><input type="checkbox" name="titularidad_confirmada" value="1" required> Verifiqué la titularidad de la ficha y de la cuenta.</label>
                        <button class="button button-outline">Vincular cuenta</button>
                    </form>
                </details>
            @endif
        @endcan

    </section>
@endsection
