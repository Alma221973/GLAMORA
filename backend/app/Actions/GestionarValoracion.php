<?php

namespace App\Actions;

use App\Models\Cliente;
use App\Models\Reservacion;
use App\Models\ValoracionServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarValoracion
{
    public function crear(Cliente $cliente, array $datos): ValoracionServicio
    {
        return DB::transaction(function () use ($cliente, $datos) {
            $cita = Reservacion::where('cliente_id', $cliente->id)->lockForUpdate()->findOrFail($datos['reservacion_id']);
            if ($cita->estado !== 'completada' || ! $cita->detalles()
                ->where('servicio_id', $datos['servicio_id'])->lockForUpdate()->first()) {
                throw ValidationException::withMessages(['servicio_id' => 'Solo se valoran servicios recibidos en una cita completada.']);
            }

            if (ValoracionServicio::withTrashed()->where('reservacion_id', $cita->id)
                ->where('servicio_id', $datos['servicio_id'])->lockForUpdate()->first()) {
                throw new ConflictHttpException('Ya valoraste este servicio de la cita.');
            }

            $valoracion = (new ValoracionServicio)->forceFill($datos);
            $valoracion->saveOrFail();

            return $valoracion;
        }, 3);
    }

    public function moderar(ValoracionServicio $valoracion, array $datos): ValoracionServicio
    {
        return DB::transaction(function () use ($valoracion, $datos) {
            $actual = ValoracionServicio::lockForUpdate()->findOrFail($valoracion->id);
            $actual->forceFill([
                'estado' => $datos['estado'],
                'motivo_moderacion' => $datos['estado'] === 'oculta' ? $datos['motivo_moderacion'] : null,
            ])->saveOrFail();

            return $actual;
        }, 3);
    }
}
