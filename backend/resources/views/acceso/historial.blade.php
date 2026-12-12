@extends('acceso.base')
@section('titulo', 'Historial de seguridad')
@section('panel')
<div class="card acceso-lista">
    @forelse($eventos as $evento)
        <details class="acceso-evento">
            <summary>{{ $evento->created_at->timezone('America/Tegucigalpa')->format('d/m/Y H:i') }} · {{ ucfirst(str_replace('.', ' ', $evento->accion)) }}
                · Administrador #{{ $evento->administrador_id }} · Rol #{{ $evento->rol_id }}
                @if($evento->usuario_id) · Cuenta #{{ $evento->usuario_id }} @endif
            </summary>
            @foreach(['Antes' => $evento->valores_anteriores, 'Después' => $evento->valores_nuevos] as $titulo => $datos)
                <strong>{{ $titulo }}</strong>
                @forelse($datos as $clave => $valor)
                    <div>{{ ucfirst(str_replace('_', ' ', $clave)) }} · {{ is_array($valor) ? implode(', ', $valor) : (is_bool($valor) ? ($valor ? 'Sí' : 'No') : $valor) }}</div>
                @empty — @endforelse
            @endforeach
        </details>
    @empty
        <p>Aquí aparecerán los cambios de cuentas, roles y permisos.</p>
    @endforelse
</div>
{{ $eventos->links('clientes.paginacion') }}
@endsection
