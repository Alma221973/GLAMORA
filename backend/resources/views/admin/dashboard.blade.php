@extends('layouts.admin')

@section('content')
    <header class="page-hero admin-hero">
        <div><p class="eyebrow">Gestión del salón</p><h1>Panel administrativo</h1>
        <p>Hola, {{ auth()->user()->name }}. ¿Qué quieres gestionar hoy?</p></div>
        <a class="button button-primary" href="{{ route('comercio.pos') }}">Abrir punto de venta</a>
    </header>
    <section class="admin-acciones" aria-label="Accesos de trabajo">
        @foreach ([
            ['Agenda', 'Consulta las citas por día, semana o profesional.', 'Ver calendario', route('reservaciones.calendario')],
            ['Pedidos', 'Revisa lo que está pendiente de preparar o recoger.', 'Ver pedidos', route('comercio.pedidos')],
            ['Clientes', 'Busca fichas y consulta sus datos de contacto.', 'Ver clientes', route('clientes.index')],
            ['Empleados', 'Gestiona fichas, horarios y servicios asignados.', 'Ver empleados', route('empleados.index')],
            ['Nóminas', 'Revisa liquidaciones, vigencias y períodos.', 'Ver nóminas', route('nominas.index')],
            ['Fidelidad', 'Consulta puntos y modera valoraciones.', 'Ver fidelidad', route('fidelidad.historial')],
            ['Usuarios, roles y permisos', 'Gestiona cuentas y revisa el historial de seguridad.', 'Gestionar acceso', route('acceso.usuarios')],
        ] as [$titulo, $detalle, $accion, $url])
            <article class="card admin-accion">
                <h2>{{ $titulo }}</h2><p>{{ $detalle }}</p>
                <a class="link-accion" href="{{ $url }}">{{ $accion }} <span aria-hidden="true">→</span></a>
            </article>
        @endforeach
    </section>
@endsection
