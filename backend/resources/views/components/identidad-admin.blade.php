@props(['registro', 'nombre' => null, 'foto' => true])
@if ($registro && auth()->check() && auth()->user()->role !== \App\Enums\UserRole::Cliente)
    <span class="identidad-admin">
        @if ($foto)
            @if ($registro instanceof \App\Models\Cliente)
                @include('clientes.avatar', ['cliente' => $registro])
            @elseif ($registro instanceof \App\Models\Empleado)
                <x-retrato :persona="$registro" />
            @elseif (!$registro->trashed() && $registro->estado === 'activo')
                @if ($registro instanceof \App\Models\Producto && ($registro->imagen_ruta || $registro->fotoDemostracion()))
                    <img src="{{ route('productos.imagen', $registro) }}" alt="" loading="lazy">
                @elseif ($registro instanceof \App\Models\Servicio && $registro->imagen_ruta)
                    <img src="{{ route('servicios.imagen', $registro) }}" alt="" loading="lazy">
                @endif
            @endif
        @endif
        <span><small class="referencia">{{ $registro->referencia() }}</small>{{ $nombre ?? $registro->nombre }}</span>
    </span>
@else
    {{ $nombre ?? $registro?->nombre }}
@endif
