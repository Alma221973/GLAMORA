@extends('layouts.admin')
@section('title', 'Agenda de '.$empleado->nombre.' · GLAMORA')
@section('content')
<div class="clientes-pagina">
    <header class="clientes-cabecera"><div class="clientes-ornamento" aria-hidden="true"><x-brand-leaves /></div><div>
        <h1>Agenda de <x-identidad-admin :registro="$empleado" /></h1>
        <a class="clientes-volver" href="{{ route('empleados.show', $empleado) }}"><span aria-hidden="true">←</span> Volver a la ficha</a></div>
    </header>
    @include('reservaciones.mensajes')
    <div class="reserva-lista">
        <details class="card agenda-panel" @if($errors->any() && old('panel') === 'servicios') open @endif>
            <summary>Servicios habilitados <span>{{ $servicios->intersect($empleado->servicios)->count() }} de {{ $servicios->count() }}</span></summary>
        <form class="reserva-formulario" method="POST" action="{{ route('empleados.agenda.servicios', $empleado) }}">
            @csrf @method('PUT')
            <input type="hidden" name="panel" value="servicios">
            <fieldset class="agenda-servicios" aria-label="Servicios habilitados">
                <p class="field-help">Marca los servicios que realiza este profesional. Para ofrecer citas también necesita turnos disponibles.</p>
                @forelse ($servicios->groupBy('categoria')->sortKeys() as $categoria => $grupo)
                    <h3>{{ $categoria }}</h3>
                    <div>
                        @foreach ($grupo as $servicio)
                            <label class="reserva-opcion">
                                <input name="servicios[]" type="checkbox" value="{{ $servicio->id }}"
                                    @checked(old('panel') === 'servicios' ? in_array($servicio->id, (array) old('servicios', [])) : $empleado->servicios->contains($servicio))>
                                <x-identidad-admin :registro="$servicio" />
                            </label>
                        @endforeach
                    </div>
                @empty
                    <p>No hay servicios activos.</p>
                @endforelse
            </fieldset>
            <button class="button button-primary" @disabled($servicios->isEmpty())>Guardar servicios</button>
        </form>
        </details>
        <details class="card agenda-panel" @if($errors->any() && old('panel') === 'turnos') open @endif>
            <summary>Turnos semanales <span>{{ $empleado->horarios->count() }}</span></summary>
            <div class="reserva-formulario">
            @php($dias = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'])
            @foreach ($empleado->horarios as $horario)
                <details class="agenda-turno" @if(old('turno_id') == $horario->id) open @endif>
                    <summary>{{ $dias[$horario->dia_semana] }} · {{ substr($horario->hora_inicio,0,5) }}–{{ substr($horario->hora_fin,0,5) }} <span>Editar</span></summary>
                    <form class="reserva-fila" method="POST" action="{{ route('empleados.agenda.eliminar', [$empleado, 'horarios', $horario->id]) }}" onsubmit="return confirm('¿Quitar este turno?')">
                        @csrf @method('DELETE')
                        <input type="hidden" name="panel" value="turnos">
                        <button class="button button-outline">Quitar turno</button>
                    </form>
                    @include('reservaciones.turno-form', ['turno' => $horario])
                </details>
            @endforeach
            @include('reservaciones.turno-form', ['turno' => null])
            </div>
        </details>
        <details class="card agenda-panel" @if($errors->any() && old('panel') === 'ausencias') open @endif>
            <summary>Ausencias y bloqueos <span>{{ $empleado->ausencias->count() }}</span></summary>
            <div class="reserva-formulario">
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
            </div>
        </details>
    </div>
</div>
@endsection
