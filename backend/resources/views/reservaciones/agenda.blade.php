@extends('layouts.admin')
@section('title', 'Agenda de '.$empleado->nombre.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>Agenda de {{ $empleado->nombre }}</h1>
        <a href="{{ route('empleados.show', $empleado) }}">Volver a la ficha</a></div>
    </header>
    @include('reservaciones.mensajes')
    <div class="reserva-lista">
        <form class="card reserva-formulario" method="POST" action="{{ route('empleados.agenda.servicios', $empleado) }}">
            @csrf @method('PUT')
            <fieldset><legend>Servicios habilitados</legend>
                @forelse ($servicios as $servicio)
                    <label class="reserva-opcion"><input name="servicios[]" type="checkbox" value="{{ $servicio->id }}" @checked($empleado->servicios->contains($servicio))> {{ $servicio->nombre }}</label>
                @empty
                    <p>No hay servicios activos.</p>
                @endforelse
            </fieldset>
            <button class="button button-primary">Guardar servicios</button>
        </form>
        <section class="card reserva-formulario">
            <h2>Turnos semanales</h2>
            @php($dias = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'])
            @foreach ($empleado->horarios as $horario)
                <form class="reserva-fila" method="POST" action="{{ route('empleados.agenda.eliminar', [$empleado, 'horarios', $horario->id]) }}" onsubmit="return confirm('¿Quitar este turno?')">
                    @csrf @method('DELETE') <span>{{ $dias[$horario->dia_semana] }} · {{ substr($horario->hora_inicio,0,5) }}–{{ substr($horario->hora_fin,0,5) }}</span>
                    <button class="button button-outline">Quitar turno</button>
                </form>
                <details>
                    <summary>Editar turno del {{ $dias[$horario->dia_semana] }}</summary>
                    @include('reservaciones.turno-form', ['turno' => $horario])
                </details>
            @endforeach
            @include('reservaciones.turno-form', ['turno' => null])
        </section>
        <section class="card reserva-formulario">
            <h2>Ausencias y bloqueos</h2>
            @foreach ($empleado->ausencias as $ausencia)
                <form class="reserva-fila" method="POST" action="{{ route('empleados.agenda.eliminar', [$empleado, 'ausencias', $ausencia->id]) }}" onsubmit="return confirm('¿Quitar este bloqueo?')">
                    @csrf @method('DELETE')
                    <span>{{ $ausencia->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('d/m/Y H:i') }} – {{ $ausencia->fin_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('d/m/Y H:i') }} {{ $ausencia->motivo }}</span>
                    <button class="button button-outline">Quitar bloqueo</button>
                </form>
                <details>
                    <summary>Editar ausencia del {{ $ausencia->inicio_at->setTimezone(\App\Models\Reservacion::ZONA_HORARIA)->format('d/m/Y H:i') }}</summary>
                    @include('reservaciones.ausencia-form', ['bloqueo' => $ausencia])
                </details>
            @endforeach
            @include('reservaciones.ausencia-form', ['bloqueo' => null])
        </section>
    </div>
</div>
@endsection
