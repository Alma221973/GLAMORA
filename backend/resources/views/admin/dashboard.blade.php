@extends('layouts.admin')

@section('title', 'Mi trabajo · GLAMORA')

@section('content')
    @php
        $usuario = auth()->user();
        $admin = $usuario->can('access-admin');
        $caja = $usuario->can('operar', \App\Models\Venta::class);
        $agendaPropia = $usuario->role === \App\Enums\UserRole::Empleado;
    @endphp
    <header class="page-hero admin-hero">
        <div><p class="eyebrow">{{ isset($fecha) ? ucfirst($fecha) : 'Equipo GLAMORA' }}</p><h1>Mi trabajo</h1>
        <p>Hola, {{ $usuario->name }}. Desde aquí puedes acceder a tus tareas del salón.</p></div>
    </header>
    @isset($fecha)
    <nav class="panel-hoy" aria-label="Trabajo pendiente">
        @foreach ([
            ['Citas activas de hoy', $citasHoy, route('reservaciones.calendario', ['vista'=>'dia'])],
            ['Por preparar', $preparacion, route('comercio.pedidos', ['estado'=>'pendiente_retiro'])],
            ['Listos para recoger', $retiro, route('comercio.pedidos', ['estado'=>'listo_retiro'])],
            ['Ventas por cobrar', $porCobrar, route('comercio.ventas', ['estado'=>'borrador'])],
        ] as [$texto, $cantidad, $destino])
            <a href="{{ $destino }}"><span>{{ $texto }}</span><strong>{{ $cantidad }}</strong><span aria-hidden="true">↗</span></a>
        @endforeach
    </nav>
    @endisset
    <section class="admin-acciones" aria-label="Accesos de trabajo">
        @php
            $accesos = collect([
                [$usuario->can('ver-agenda-interna'), $agendaPropia ? 'Mi agenda' : 'Agenda interna', $agendaPropia ? 'Consulta las citas que tienes asignadas.' : 'Consulta las citas del salón por día o semana.', 'Ver agenda', 'reservaciones.calendario'],
                [$usuario->can('ver-agenda-interna'), 'Reservaciones', 'Busca citas y abre sus detalles.', 'Ver reservaciones', 'reservaciones.index'],
                [$caja, 'Punto de venta', 'Registra compras y cobros en el salón.', 'Abrir caja', 'comercio.pos'],
                [$caja, 'Pedidos', 'Revisa los pedidos por preparar o recoger.', 'Ver pedidos', 'comercio.pedidos'],
                [$caja, 'Ventas', 'Consulta cobros y comprobantes.', 'Ver ventas', 'comercio.ventas'],
                [$usuario->can('viewAny', \App\Models\Cliente::class), 'Clientes', 'Busca fichas y consulta sus datos de contacto.', 'Ver clientes', 'clientes.index'],
                [$usuario->can('viewAny', \App\Models\Empleado::class), 'Empleados', 'Consulta el directorio del equipo.', 'Ver empleados', 'empleados.index'],
                [$usuario->can('viewAny', \App\Models\Servicio::class), 'Servicios', 'Consulta el catálogo, los precios y la duración.', 'Ver servicios', 'servicios.index'],
                [$caja, 'Productos', 'Consulta el catálogo y las existencias.', 'Ver productos', 'productos.index'],
                [$admin, 'Nóminas', 'Revisa liquidaciones, condiciones y períodos de pago.', 'Ver nóminas', 'nominas.index'],
                [$usuario->permite('fidelidad:administrar'), 'Fidelidad', 'Consulta puntos, cumpleaños y valoraciones.', 'Ver fidelidad', 'fidelidad.historial'],
                [$admin, 'Usuarios, roles y permisos', 'Gestiona el acceso del personal al sistema.', 'Gestionar acceso', 'acceso.usuarios'],
            ])->filter(fn ($acceso) => $acceso[0]);
        @endphp
        @forelse ($accesos as [, $titulo, $detalle, $accion, $ruta])
            <a class="card admin-accion" href="{{ route($ruta) }}">
                <span class="panel-marca" aria-hidden="true"><x-brand-leaves /></span>
                <h2>{{ $titulo }}</h2><p>{{ $detalle }}</p>
                <span class="panel-ir">{{ $accion }} <span aria-hidden="true">→</span></span>
            </a>
        @empty
            <div class="card"><p>Tu cuenta todavía no tiene tareas habilitadas. Pide a administración que revise tus permisos.</p></div>
        @endforelse
    </section>
@endsection
