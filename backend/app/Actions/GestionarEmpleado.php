<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\DetalleReservacion;
use App\Models\Empleado;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarEmpleado
{
    public function guardar(Empleado $empleado, array $datos): Empleado
    {
        try {
            return $empleado->getConnection()->transaction(function () use ($empleado, $datos): Empleado {
                if ($empleado->exists) {
                    $empleado = $empleado->newQuery()->lockForUpdate()->findOrFail($empleado->id);
                    if (($datos['estado'] ?? null) === 'inactivo' && $empleado->estado !== 'inactivo') {
                        DetalleReservacion::exigirAgendaLibre($empleado->detallesReservacion());
                    }
                }

                if (array_key_exists('user_id', $datos)) {
                    $cuenta = $datos['user_id'];

                    if ($cuenta !== null && ! User::query()->whereKey($cuenta)
                        ->where('role', UserRole::Empleado->value)->lockForUpdate()->first()) {
                        throw ValidationException::withMessages(['user_id' => 'La cuenta seleccionada debe tener el rol empleado.']);
                    }

                    $empleado->user_id = $cuenta;
                }

                $empleado->fill(Arr::except($datos, ['user_id']));

                if (! $empleado->save()) {
                    throw new ConflictHttpException('No se pudo guardar al empleado.');
                }

                return $empleado;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['user_id' => 'La cuenta ya está vinculada a otra ficha de empleado.']);
        }
    }

    public function eliminar(Empleado $empleado): void
    {
        $empleado->getConnection()->transaction(function () use ($empleado): void {
            $activo = $empleado->newQuery()->lockForUpdate()->findOrFail($empleado->id);
            DetalleReservacion::exigirAgendaLibre($activo->detallesReservacion());

            if ($activo->delete() !== true) {
                throw new ConflictHttpException('No se pudo eliminar al empleado.');
            }
        });
    }

    public function restaurar(int $id): Empleado
    {
        return (new Empleado)->getConnection()->transaction(function () use ($id): Empleado {
            $empleado = Empleado::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($empleado->restore() !== true) {
                throw new ConflictHttpException('No se pudo restaurar al empleado.');
            }

            return $empleado;
        });
    }
}
