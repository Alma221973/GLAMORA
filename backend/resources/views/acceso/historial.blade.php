@extends('acceso.base')
@section('titulo', 'Historial de seguridad')
@section('panel')
<p class="field-help">Si cambia el acceso de una cuenta, busca aquí quién hizo el cambio y cuándo. Selecciona un registro para ver el detalle.</p>
<div class="acceso-form">

    @php
        $etiquetas = array_merge(...array_values(config('permisos.grupos')));
        $campos = ['activo' => 'Cuenta o rol activo', 'rol_id' => 'Rol asignado', 'nombre' => 'Nombre', 'permisos' => 'Permisos'];
    @endphp
    @forelse($eventos as $evento)
        @php
            $antes = $evento->valores_anteriores ?? [];
            $despues = $evento->valores_nuevos ?? [];
            $cambios = array_filter(array_unique([...array_keys($antes), ...array_keys($despues)]),
                fn ($clave) => ($antes[$clave] ?? null) !== ($despues[$clave] ?? null));
        @endphp
        <details class="card acceso-auditoria">
            <summary>
                <strong>{{ ucfirst(str_replace('.', ' ', $evento->accion)) }}</strong>
                <time datetime="{{ $evento->created_at->toIso8601String() }}">{{ $evento->created_at->timezone('America/Tegucigalpa')->format('d/m/Y · H:i') }}</time>
                <span>{{ $evento->afectado ?? $evento->rol_actual ?? $antes['nombre'] ?? 'Rol archivado' }} · Por {{ $evento->responsable ?? 'Administrador' }}</span>
            </summary>
            <div class="acceso-grid acceso-comparacion">
                @forelse($cambios as $clave)
                    <section>
                        <h3>{{ $campos[$clave] ?? ucfirst(str_replace('_', ' ', $clave)) }}</h3>
                        <dl>
                            @foreach(['Antes' => $antes, 'Después' => $despues] as $titulo => $datos)
                                @php
                                    $valor = $datos[$clave] ?? null;
                                @endphp
                                <dt>{{ $titulo }}</dt>
                                <dd>{{ match (true) {
                                    is_array($valor) => $valor ? implode(' · ', array_map(fn ($permiso) => $etiquetas[$permiso] ?? $permiso, $valor)) : 'Sin permisos',
                                    is_bool($valor) => $valor ? 'Sí' : 'No',
                                    $clave === 'rol_id' && $valor !== null => (int) $valor === (int) $evento->rol_id && $evento->rol_actual ? $evento->rol_actual : 'Rol #'.$valor,
                                    default => $valor ?? 'Sin registro',
                                } }}</dd>
                            @endforeach
                        </dl>
                    </section>
                @empty
                    <p>No cambió el rol ni el estado registrado.</p>
                @endforelse
            </div>
        </details>
    @empty
        <p>Aquí aparecerán los cambios de cuentas, roles y permisos.</p>
    @endforelse
</div>
{{ $eventos->links('clientes.paginacion') }}
@endsection
