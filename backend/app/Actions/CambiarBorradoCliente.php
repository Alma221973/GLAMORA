<?php

namespace App\Actions;

use App\Models\Cliente;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CambiarBorradoCliente
{
    public function eliminar(Cliente $cliente): void
    {
        $cliente->getConnection()->transaction(function () use ($cliente): void {
            $activo = $cliente->newQuery()->lockForUpdate()->findOrFail($cliente->getKey());
            if ($activo->getConnection()->getSchemaBuilder()->hasTable('reservaciones')
                && $activo->reservaciones()->whereIn('estado', ['pendiente', 'confirmada'])
                    ->where('fin_at', '>', now())->lockForUpdate()->first()) {
                throw new ConflictHttpException('Reprograma o cancela primero las citas vigentes del cliente.');
            }

            if ($activo->delete() !== true) {
                throw new ConflictHttpException('No se pudo eliminar al cliente.');
            }
        });
    }

    public function restaurar(int $id): Cliente
    {
        return (new Cliente)->getConnection()->transaction(function () use ($id): Cliente {
            $cliente = Cliente::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($cliente->restore() !== true) {
                throw new ConflictHttpException('No se pudo restaurar al cliente.');
            }

            return $cliente;
        });
    }
}
