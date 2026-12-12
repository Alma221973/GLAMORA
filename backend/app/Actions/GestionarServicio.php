<?php

namespace App\Actions;

use App\Models\DetalleReservacion;
use App\Models\Servicio;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarServicio
{
    public function guardar(Servicio $servicio, array $datos): Servicio
    {
        try {
            return $servicio->getConnection()->transaction(function () use ($servicio, $datos): Servicio {
                if ($servicio->exists) {
                    $servicio = $servicio->newQuery()->lockForUpdate()->findOrFail($servicio->id);
                    if (($datos['estado'] ?? null) === 'inactivo' && $servicio->estado !== 'inactivo') {
                        DetalleReservacion::exigirAgendaLibre($servicio->detallesReservacion());
                    }
                }

                $imagen = $datos['imagen'] ?? null;
                if ($imagen instanceof UploadedFile) {
                    $extension = match ($imagen->getMimeType()) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => throw ValidationException::withMessages(['imagen' => 'El formato de imagen no está permitido.']),
                    };

                    $ruta = Storage::disk('local')->putFileAs('servicios', $imagen, Str::uuid().'.'.$extension);
                    if ($ruta === false) {
                        throw ValidationException::withMessages(['imagen' => 'No se pudo guardar la imagen. Inténtalo nuevamente.']);
                    }

                    $servicio->imagen_ruta = $ruta;
                }

                $servicio->fill(Arr::only($datos, $servicio->getFillable()));
                if (! $servicio->save()) {
                    throw new ConflictHttpException('No se pudo guardar el servicio.');
                }

                return $servicio;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nombre' => 'Ya existe un servicio con ese nombre en esta categoría, incluso en papelera.']);
        }
    }

    public function eliminar(Servicio $servicio): void
    {
        $servicio->getConnection()->transaction(function () use ($servicio): void {
            $activo = $servicio->newQuery()->lockForUpdate()->findOrFail($servicio->id);
            DetalleReservacion::exigirAgendaLibre($activo->detallesReservacion());

            if ($activo->delete() !== true) {
                throw new ConflictHttpException('No se pudo eliminar el servicio.');
            }
        });
    }

    public function restaurar(int $id): Servicio
    {
        return (new Servicio)->getConnection()->transaction(function () use ($id): Servicio {
            $servicio = Servicio::onlyTrashed()->lockForUpdate()->findOrFail($id);

            if ($servicio->restore() !== true) {
                throw new ConflictHttpException('No se pudo restaurar el servicio.');
            }

            return $servicio;
        });
    }
}
