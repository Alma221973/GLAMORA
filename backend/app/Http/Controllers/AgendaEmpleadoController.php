<?php

namespace App\Http\Controllers;

use App\Actions\DisponibilidadReservacion;
use App\Models\Empleado;
use App\Models\HorarioEmpleado;
use App\Models\Reservacion;
use App\Models\Servicio;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgendaEmpleadoController extends Controller
{
    public function show(Request $request, Empleado $empleado)
    {
        Gate::authorize('administrar', Reservacion::class);
        $empleado->load(['servicios', 'horarios' => fn ($q) => $q->orderBy('dia_semana')->orderBy('hora_inicio'),
            'ausencias' => fn ($q) => $q->orderBy('inicio_at')]);

        if ($request->is('api/*')) {
            return response()->json(['data' => [
                'servicios' => $empleado->servicios->map->only(['id', 'nombre']),
                'horarios' => $empleado->horarios->map->only(['id', 'dia_semana', 'hora_inicio', 'hora_fin']),
                'ausencias' => $empleado->ausencias->map(fn ($ausencia) => [
                    'id' => $ausencia->id,
                    'inicio' => $ausencia->inicio_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String(),
                    'fin' => $ausencia->fin_at->setTimezone(Reservacion::ZONA_HORARIA)->toIso8601String(),
                    'motivo' => $ausencia->motivo,
                ]),
            ]]);
        }

        $servicios = Servicio::where('estado', 'activo')->orderBy('nombre')->get();

        return view('reservaciones.agenda', compact('empleado', 'servicios'));
    }

    public function servicios(Request $request, Empleado $empleado)
    {
        Gate::authorize('administrar', Reservacion::class);
        $datos = $request->validate([
            'servicios' => 'nullable|array',
            'servicios.*' => ['integer', 'distinct', Rule::exists('servicios', 'id')->whereNull('deleted_at')->where('estado', 'activo')],
        ]);

        return $this->cambiar($request, $empleado, function ($empleado) use ($datos) {
            $ids = $datos['servicios'] ?? [];
            if ($this->futuras($empleado)->whereNotIn('servicio_id', $ids)->lockForUpdate()->first()) {
                $this->conflicto('servicios');
            }
            $empleado->servicios()->sync($ids);
        });
    }

    public function horario(Request $request, Empleado $empleado, ?int $id = null)
    {
        Gate::authorize('administrar', Reservacion::class);
        $datos = $request->validate([
            'dia_semana' => 'required|integer|between:1,7',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio',
        ]);

        return $this->cambiar($request, $empleado, function ($empleado) use ($datos, $id) {
            $datos['hora_inicio'] .= ':00';
            $datos['hora_fin'] .= ':00';
            if (! DisponibilidadReservacion::dentroDelSalon((int) $datos['dia_semana'], $datos['hora_inicio'], $datos['hora_fin'])) {
                throw ValidationException::withMessages(['hora_inicio' => 'El turno debe quedar dentro del horario de atención del salón.']);
            }
            $horario = $id ? $empleado->horarios()->lockForUpdate()->findOrFail($id) : null;
            if ($empleado->horarios()->where('dia_semana', $datos['dia_semana'])
                ->when($horario, fn ($q) => $q->whereKeyNot($horario->id))
                ->where('hora_inicio', '<', $datos['hora_fin'])->where('hora_fin', '>', $datos['hora_inicio'])->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['hora_inicio' => 'Ya hay un turno que se superpone.']);
            }
            if ($horario) {
                $this->comprobarTurno($empleado, $horario, $datos);
                $horario->update($datos);
            } else {
                $empleado->horarios()->create($datos);
            }
        }, $id ? 200 : 201);
    }

    public function ausencia(Request $request, Empleado $empleado, ?int $id = null)
    {
        Gate::authorize('administrar', Reservacion::class);
        $datos = $request->validate([
            'inicio' => 'required|date_format:Y-m-d\TH:i',
            'fin' => 'required|date_format:Y-m-d\TH:i|after:inicio',
            'motivo' => 'nullable|string|max:160',
        ]);
        $inicio = CarbonImmutable::parse($datos['inicio'], Reservacion::ZONA_HORARIA)->utc();
        $fin = CarbonImmutable::parse($datos['fin'], Reservacion::ZONA_HORARIA)->utc();

        return $this->cambiar($request, $empleado, function ($empleado) use ($datos, $inicio, $fin, $id) {
            $ausencia = $id ? $empleado->ausencias()->lockForUpdate()->findOrFail($id) : null;
            if ($this->futuras($empleado)->where('detalles_reservacion.inicio_at', '<', $fin)->where('detalles_reservacion.fin_at', '>', $inicio)->lockForUpdate()->first()) {
                $this->conflicto('inicio');
            }
            if ($empleado->ausencias()->when($ausencia, fn ($q) => $q->whereKeyNot($ausencia->id))
                ->where('inicio_at', '<', $fin)->where('fin_at', '>', $inicio)->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['inicio' => 'Ya hay una ausencia que se superpone.']);
            }
            $atributos = ['inicio_at' => $inicio, 'fin_at' => $fin, 'motivo' => $datos['motivo'] ?? null];
            if ($ausencia) {
                $ausencia->update($atributos);
            } else {
                $empleado->ausencias()->create($atributos);
            }
        }, $id ? 200 : 201);
    }

    public function eliminar(Request $request, Empleado $empleado, string $tipo, int $id)
    {
        Gate::authorize('administrar', Reservacion::class);

        return $this->cambiar($request, $empleado, function ($empleado) use ($tipo, $id) {
            if ($tipo === 'ausencias') {
                $empleado->ausencias()->lockForUpdate()->findOrFail($id)->delete();

                return;
            }

            $horario = $empleado->horarios()->lockForUpdate()->findOrFail($id);
            $this->comprobarTurno($empleado, $horario);
            $horario->delete();
        });
    }

    private function comprobarTurno(Empleado $empleado, HorarioEmpleado $anterior, array $nuevo = []): void
    {
        $afectadas = $this->futuras($empleado)->lockForUpdate()->get()->contains(function ($detalle) use ($anterior, $nuevo) {
            $inicio = $detalle->inicio_at->setTimezone(Reservacion::ZONA_HORARIA);
            $fin = $detalle->fin_at->setTimezone(Reservacion::ZONA_HORARIA);
            $dia = $inicio->dayOfWeekIso;
            $desde = $inicio->format('H:i:s');
            $hasta = $fin->format('H:i:s');

            return $dia === $anterior->dia_semana && $desde >= $anterior->hora_inicio && $hasta <= $anterior->hora_fin
                && ($nuevo === [] || $dia !== (int) $nuevo['dia_semana'] || $desde < $nuevo['hora_inicio'] || $hasta > $nuevo['hora_fin']);
        });
        if ($afectadas) {
            $this->conflicto('horarios');
        }
    }

    private function futuras(Empleado $empleado)
    {
        return $empleado->detallesReservacion()->agendaVigente()->where('detalles_reservacion.fin_at', '>', now());
    }

    private function conflicto(string $campo): never
    {
        throw ValidationException::withMessages([$campo => 'Reprograma o cancela primero las citas vigentes afectadas.']);
    }

    private function cambiar(Request $request, Empleado $empleado, callable $cambio, int $codigo = 200)
    {
        DB::transaction(fn () => $cambio(Empleado::lockForUpdate()->findOrFail($empleado->id)), 3);

        return $request->is('api/*') ? response()->json(['message' => 'Agenda actualizada.'], $codigo)
            : back()->with('exito', 'Agenda actualizada.');
    }
}
