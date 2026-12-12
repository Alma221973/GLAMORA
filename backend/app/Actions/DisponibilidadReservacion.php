<?php

namespace App\Actions;

use App\Models\AusenciaEmpleado;
use App\Models\DetalleReservacion;
use App\Models\Empleado;
use App\Models\HorarioEmpleado;
use App\Models\Reservacion;
use App\Models\Servicio;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DisponibilidadReservacion
{
    public static function dentroDelSalon(int $dia, string $desde, string $hasta): bool
    {
        return $desde < $hasta && collect(config('reservaciones.horario_salon.'.$dia, []))
            ->contains(fn (array $turno) => $turno[0].':00' <= $desde && $turno[1].':00' >= $hasta);
    }

    public function tramos(CarbonImmutable $inicio, array $items, ?Reservacion $cita = null, bool $bloquear = false): array
    {
        $historicos = $cita?->detalles()->orderBy('orden')->get()->groupBy('servicio_id');
        $tramos = [];

        foreach ($items as $orden => $item) {
            $idEmpleado = $item['empleado_id'];
            $idServicio = $item['servicio_id'];
            $empleado = Empleado::where('estado', 'activo')->whereKey($idEmpleado);
            $servicio = Servicio::where('estado', 'activo')->whereKey($idServicio);
            $personal = $bloquear ? $empleado->lockForUpdate()->first() : $empleado->first();
            $oferta = $bloquear ? $servicio->lockForUpdate()->first() : $servicio->first();
            $habilitado = $personal?->servicios()->where('servicios.id', $idServicio);
            if (! $oferta || ! $habilitado || ! ($bloquear ? $habilitado->lockForUpdate()->first() : $habilitado->first())) {
                throw new ConflictHttpException('El empleado debe estar activo y habilitado para un servicio activo.');
            }

            $anterior = $historicos?->get($idServicio)?->shift();
            $duracion = $anterior?->duracion_minutos ?? $oferta->duracion_minutos;
            $fin = $inicio->addMinutes($duracion);
            $this->comprobar($idEmpleado, $inicio, $fin, $cita, $bloquear);
            $tramos[] = [
                'orden' => $orden + 1,
                'servicio_id' => $idServicio,
                'empleado_id' => $idEmpleado,
                'inicio_at' => $inicio->utc(),
                'fin_at' => $fin->utc(),
                'precio_acordado' => $anterior?->precio_acordado ?? $oferta->precio,
                'duracion_minutos' => $duracion,
            ];
            $inicio = $fin;
        }

        return $tramos;
    }

    public function comprobarCliente(int $cliente, CarbonImmutable $inicio, CarbonImmutable $fin, ?Reservacion $cita = null, bool $bloquear = false): void
    {
        $ocupacion = Reservacion::where('cliente_id', $cliente)
            ->when($cita, fn ($q) => $q->whereKeyNot($cita->id))
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('inicio_at', '<', $fin->utc())->where('fin_at', '>', $inicio->utc());

        if ($this->hay($ocupacion, $bloquear)) {
            throw new ConflictHttpException('El cliente ya tiene una cita en ese horario.');
        }
    }

    private function comprobar(int $empleado, CarbonImmutable $inicio, CarbonImmutable $fin, ?Reservacion $cita, bool $bloquear): void
    {
        $local = $inicio->setTimezone(Reservacion::ZONA_HORARIA);
        $finLocal = $fin->setTimezone(Reservacion::ZONA_HORARIA);
        $desde = $local->format('H:i:s');
        $hasta = $finLocal->format('H:i:s');
        $salon = self::dentroDelSalon($local->dayOfWeekIso, $desde, $hasta);
        $turno = HorarioEmpleado::where('empleado_id', $empleado)->where('dia_semana', $local->dayOfWeekIso)
            ->where('hora_inicio', '<=', $desde)->where('hora_fin', '>=', $hasta);

        if (! $local->isSameDay($finLocal) || ! $salon || ! $this->hay($turno, $bloquear)) {
            throw new ConflictHttpException('El horario está fuera de la atención del salón o del turno del empleado.');
        }

        $ausencias = AusenciaEmpleado::where('empleado_id', $empleado)
            ->where('inicio_at', '<', $fin->utc())->where('fin_at', '>', $inicio->utc());
        $ocupadas = DetalleReservacion::agendaVigente()->where('detalles_reservacion.empleado_id', $empleado)
            ->where('detalles_reservacion.inicio_at', '<', $fin->utc())->where('detalles_reservacion.fin_at', '>', $inicio->utc())
            ->when($cita, fn ($q) => $q->where('detalles_reservacion.reservacion_id', '!=', $cita->id));
        if ($this->hay($ausencias, $bloquear) || $this->hay($ocupadas, $bloquear)) {
            throw new ConflictHttpException('Ese horario ya no está disponible.');
        }
    }

    private function hay($consulta, bool $bloquear): bool
    {
        return $bloquear ? $consulta->lockForUpdate()->first() !== null : $consulta->exists();
    }
}
