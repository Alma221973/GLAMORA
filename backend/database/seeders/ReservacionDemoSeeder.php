<?php

namespace Database\Seeders;

use App\Actions\GestionarReservacion;
use App\Enums\UserRole;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Reservacion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReservacionDemoSeeder extends Seeder
{
    public function run(GestionarReservacion $gestionar): void
    {
        $conexion = DB::connection();
        $esLocal = app()->isLocal() && $conexion->getDriverName() === 'mysql' && $conexion->getDatabaseName() === 'glamora'
            && $conexion->getConfig('host') === '127.0.0.1' && (int) $conexion->getConfig('port') === 3307;
        $esPrueba = app()->runningUnitTests() && $conexion->getDriverName() === 'sqlite' && $conexion->getDatabaseName() === ':memory:';
        if ((! $esLocal && ! $esPrueba) || ! config('reservaciones.horario_salon')) {
            throw new RuntimeException('La demostración requiere un entorno local y un horario de atención configurado.');
        }

        $guardOriginal = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuarioOriginal = $web->user();
        try {
            DB::transaction(function () use ($gestionar, $web) {
                $actor = User::where('email', 'admin@glamora.test')->where('role', UserRole::Administrador->value)
                    ->lockForUpdate()->firstOrFail();
                Auth::shouldUse('web');
                $web->setUser($actor);

                $correos = array_map(fn ($numero) => sprintf('glamora-demo-%02d@example.test', $numero), range(1, 20));
                $clientes = Cliente::whereIn('correo_contacto', $correos)->whereNull('user_id')->get()->groupBy('correo_contacto');
                $staff = Empleado::where('correo_contacto', 'like', 'glamora-empleado-demo-%@example.test')
                    ->where('estado', 'activo')->with(['servicios' => fn ($q) => $q->where('servicios.estado', 'activo')->orderBy('servicios.id')])
                    ->orderBy('id')->get()->filter(fn ($empleado) => $empleado->servicios->isNotEmpty());

                foreach ($correos as $indice => $correo) {
                    $fichas = $clientes->get($correo);
                    if ($fichas?->count() !== 1) {
                        throw new RuntimeException('Se necesitan los 20 clientes ficticios sin cuenta vinculada y con correos únicos.');
                    }
                    $cliente = $fichas->first();
                    $clave = sprintf('6c47803b-a7d6-4588-b7a2-%012d', $indice + 1);
                    if (Reservacion::withTrashed()->where('cliente_id', $cliente->id)->where('clave_solicitud', $clave)->exists()) {
                        continue;
                    }
                    if (! $this->crear($gestionar, $actor, $cliente, $clave, $staff)) {
                        throw new RuntimeException('No hay suficientes horarios disponibles para el personal ficticio en los próximos 60 días.');
                    }
                }
            });
        } finally {
            $usuarioOriginal ? $web->setUser($usuarioOriginal) : $web->forgetUser();
            Auth::shouldUse($guardOriginal);
        }
    }

    private function crear(GestionarReservacion $gestionar, User $actor, Cliente $cliente, string $clave, iterable $staff): bool
    {
        $manana = CarbonImmutable::tomorrow(Reservacion::ZONA_HORARIA);
        foreach (range(0, 59) as $offset) {
            $dia = $manana->addDays($offset);
            foreach (config('reservaciones.horario_salon.'.$dia->dayOfWeekIso, []) as [$desde, $hasta]) {
                $inicio = CarbonImmutable::parse($dia->toDateString().' '.$desde, Reservacion::ZONA_HORARIA);
                $fin = CarbonImmutable::parse($dia->toDateString().' '.$hasta, Reservacion::ZONA_HORARIA);
                for ($hora = $inicio; $hora < $fin; $hora = $hora->addMinutes(30)) {
                    foreach ($staff as $empleado) {
                        foreach ($empleado->servicios as $servicio) {
                            try {
                                $gestionar->guardar([
                                    'cliente_id' => $cliente->id,
                                    'inicio' => $hora->format('Y-m-d\TH:i'),
                                    'clave_solicitud' => $clave,
                                    'detalles' => [['empleado_id' => $empleado->id, 'servicio_id' => $servicio->id]],
                                ], $actor);

                                return true;
                            } catch (ConflictHttpException) {
                                // Buscar el siguiente horario disponible para el personal ficticio.
                            }
                        }
                    }
                }
            }
        }

        return false;
    }
}
