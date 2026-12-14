<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Reservacion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class GestionarReservacion
{
    public function __construct(private DisponibilidadReservacion $disponibilidad) {}

    public function guardar(array $datos, User $actor, ?Reservacion $cita = null): Reservacion
    {
        return DB::transaction(function () use ($datos, $actor, $cita) {
            $cita = $cita ? Reservacion::lockForUpdate()->findOrFail($cita->id) : null;
            $enLinea = $actor->role === UserRole::Cliente;
            $cliente = $this->cliente($datos, $actor, $cita);
            $items = array_map(fn ($item) => [
                'empleado_id' => (int) $item['empleado_id'],
                'servicio_id' => (int) $item['servicio_id'],
            ], $datos['detalles']);
            $huella = hash('sha256', json_encode([$datos['inicio'], $items], JSON_THROW_ON_ERROR));

            if (! $cita) {
                $previa = Reservacion::withTrashed()->where('cliente_id', $cliente->id)
                    ->where('clave_solicitud', $datos['clave_solicitud'])->lockForUpdate()->first();
                if ($previa) {
                    if ($previa->trashed() || $previa->huella_solicitud !== $huella) {
                        throw new ConflictHttpException('La clave de solicitud ya fue utilizada.');
                    }

                    return $previa;
                }
            } elseif (! $this->vigente($cita)) {
                throw new ConflictHttpException('Solo se puede reprogramar una cita vigente.');
            }

            $inicio = CarbonImmutable::parse($datos['inicio'], Reservacion::ZONA_HORARIA)->utc();
            if ($inicio->isPast()) {
                throw new ConflictHttpException('Selecciona un horario futuro.');
            }

            $anteriores = $cita?->detalles()->pluck('empleado_id')->all() ?? [];
            $ids = array_unique(array_merge($anteriores, array_column($datos['detalles'], 'empleado_id')));
            Empleado::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();

            $tramos = $this->disponibilidad->tramos($inicio, $items, $cita, true);
            $fin = end($tramos)['fin_at'];

            $this->disponibilidad->comprobarCliente($cliente->id, $inicio, $fin, $cita, true);

            $cita ??= new Reservacion([
                'cliente_id' => $cliente->id,
                'estado' => 'pendiente',
                'origen' => $enLinea ? 'en_linea' : 'presencial',
                'clave_solicitud' => $datos['clave_solicitud'],
                'huella_solicitud' => $huella,
            ]);
            if (! $cita->fill(['inicio_at' => $inicio, 'fin_at' => $fin])->save()) {
                $this->invalida();
            }
            foreach ($cita->detalles()->get() as $detalle) {
                if (! $detalle->delete()) {
                    $this->invalida();
                }
            }
            foreach ($tramos as $tramo) {
                if (! $cita->detalles()->make($tramo)->save()) {
                    $this->invalida();
                }
            }

            return $cita;
        }, 3);
    }

    private function cliente(array $datos, User $actor, ?Reservacion $cita): Cliente
    {
        if ($actor->role !== UserRole::Cliente) {
            return Cliente::lockForUpdate()->findOrFail($cita?->cliente_id ?? $datos['cliente_id']);
        }

        User::lockForUpdate()->findOrFail($actor->id);
        $cliente = Cliente::withTrashed()->where('user_id', $actor->id)->lockForUpdate()->first();
        if ($cliente?->trashed() || ($cita && $cita->cliente_id !== $cliente?->id)) {
            abort(403);
        }
        if ($cliente) {
            return $cliente;
        }
        if (Cliente::withTrashed()->where('correo_contacto', $actor->email)->lockForUpdate()->first()) {
            throw ValidationException::withMessages(['telefono' => 'Solicita a recepción verificar y vincular tu ficha antes de reservar.']);
        }
        if (empty($datos['telefono'])) {
            throw ValidationException::withMessages(['telefono' => 'Ingresa tu teléfono para crear tu ficha.']);
        }

        $cliente = new Cliente(['nombre' => $actor->name, 'telefono' => $datos['telefono'], 'correo_contacto' => $actor->email]);
        $cliente->user_id = $actor->id;
        $cliente->save();

        return $cliente;
    }

    public function crearAccesoCliente(int $id, string $correo, string $clave): void
    {
        try {
            DB::transaction(function () use ($id, $correo, $clave) {
                $cliente = Cliente::lockForUpdate()->findOrFail($id);
                if ($cliente->user_id) {
                    throw ValidationException::withMessages(['correo' => 'Esta ficha ya tiene una cuenta vinculada.']);
                }
                if (User::where('email', $correo)->exists()) {
                    throw ValidationException::withMessages(['correo' => 'Ya existe una cuenta con este correo. Usa Vincular cuenta existente.']);
                }
                if (Cliente::withTrashed()->whereKeyNot($id)->whereRaw('LOWER(correo_contacto) = ?', [$correo])->exists()) {
                    throw ValidationException::withMessages(['correo' => 'Este correo figura en otra ficha. Verifica a quién pertenece antes de crear el acceso.']);
                }
                $cuenta = new User(['name' => $cliente->nombre, 'email' => $correo, 'password' => $clave]);
                $cuenta->role = UserRole::Cliente;
                $cuenta->saveOrFail();
                $cliente->usuario()->associate($cuenta);
                if (! $cliente->save()) {
                    $this->invalida();
                }
            }, 3);
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['correo' => 'No se pudo crear el acceso. Revisa si el correo ya está en uso.']);
        }
    }

    public function vincularCliente(int $id, string $correo): void
    {
        DB::transaction(function () use ($id, $correo) {
            $cuenta = User::where('email', $correo)->conRol(UserRole::Cliente)->lockForUpdate()->first();
            if (! $cuenta) {
                throw ValidationException::withMessages(['correo' => 'La cuenta debe existir y tener el rol cliente.']);
            }
            $cliente = Cliente::lockForUpdate()->findOrFail($id);
            $vinculado = Cliente::withTrashed()->where('user_id', $cuenta->id)->lockForUpdate()->first();
            if (($cliente->user_id && $cliente->user_id !== $cuenta->id)
                || ($vinculado && $vinculado->id !== $cliente->id)) {
                throw ValidationException::withMessages(['correo' => 'La ficha o la cuenta ya tiene otro vínculo.']);
            }
            if (! $cliente->user_id) {
                $cliente->user_id = $cuenta->id;
                if (! $cliente->save()) {
                    $this->invalida();
                }
            }
        }, 3);
    }

    public function cambiar(int $id, string $accion, User $actor): ?Reservacion
    {
        return DB::transaction(function () use ($id, $accion, $actor) {
            $cita = ($accion === 'restaurar' ? Reservacion::onlyTrashed() : Reservacion::query())
                ->lockForUpdate()->findOrFail($id);
            if ($actor->role === UserRole::Cliente) {
                $cliente = $cita->cliente()->where('user_id', $actor->id)->lockForUpdate()->first();
                abort_unless($accion === 'cancelar' && $cliente, 403);
            }

            $ids = $cita->detalles()->pluck('empleado_id')->all();
            Empleado::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $cambio = match ($accion) {
                'confirmar' => $cita->estado === 'pendiente' && $this->vigente($cita)
                    ? $this->confirmar($cita) : $this->invalida(),
                'cancelar' => in_array($cita->estado, ['pendiente', 'confirmada'], true)
                    && ($actor->role !== UserRole::Cliente || $this->vigente($cita))
                    ? $cita->update(['estado' => 'cancelada']) : $this->invalida(),
                'completar', 'no-asistio' => $cita->estado === 'confirmada'
                    && ($accion === 'completar' ? $cita->fin_at : $cita->inicio_at)->isPast()
                    ? $cita->update(['estado' => $accion === 'completar' ? 'completada' : 'no_asistio']) : $this->invalida(),
                'eliminar' => in_array($cita->estado, ['cancelada', 'no_asistio'], true) ? $cita->delete() : $this->invalida(),
                'restaurar' => $cita->estado === 'cancelada' ? $cita->restore() : $this->invalida(),
                default => abort(404),
            };
            if (! $cambio) {
                $this->invalida();
            }

            return $accion === 'eliminar' ? null : $cita;
        }, 3);
    }

    private function confirmar(Reservacion $cita): bool
    {
        $items = $cita->detalles()->orderBy('orden')->get(['empleado_id', 'servicio_id'])->toArray();
        $this->disponibilidad->tramos($cita->inicio_at, $items, $cita, true);

        return $cita->update(['estado' => 'confirmada']);
    }

    private function vigente(Reservacion $cita): bool
    {
        return in_array($cita->estado, ['pendiente', 'confirmada'], true) && $cita->inicio_at->isFuture();
    }

    private function invalida(): never
    {
        throw new ConflictHttpException('La acción no está permitida en el estado actual de la cita.');
    }
}
