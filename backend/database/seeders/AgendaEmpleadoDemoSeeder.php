<?php

namespace Database\Seeders;

use App\Actions\DisponibilidadReservacion;
use App\Enums\UserRole;
use App\Models\Empleado;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AgendaEmpleadoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $conexion = DB::connection();
        $local = app()->isLocal() && $conexion->getDriverName() === 'mysql' && $conexion->getDatabaseName() === 'glamora'
            && $conexion->getConfig('host') === '127.0.0.1' && (int) $conexion->getConfig('port') === 3307;
        $pruebas = app()->runningUnitTests() && $conexion->getDriverName() === 'sqlite' && $conexion->getDatabaseName() === ':memory:';
        if (! $local && ! $pruebas) {
            throw new RuntimeException('La agenda ficticia requiere MySQL glamora local o SQLite en memoria.');
        }

        $guard = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuario = $web->user();
        try {
            $conexion->transaction(function () use ($web) {
                $actor = User::where('email', 'admin@glamora.test')->where('role', UserRole::Administrador->value)
                    ->lockForUpdate()->firstOrFail();
                Auth::shouldUse('web');
                $web->setUser($actor);

                $fichas = Empleado::where('correo_contacto', 'glamora-empleado-demo-01@example.test')
                    ->where('estado', 'activo')->whereNull('user_id')->lockForUpdate()->get();
                if ($fichas->count() !== 1) {
                    throw new RuntimeException('Se necesita una única ficha ficticia activa con correo glamora-empleado-demo-01@example.test y sin cuenta vinculada.');
                }
                $empleado = $fichas->first();
                if (! DB::table('empleado_servicio')->where('empleado_id', $empleado->id)->exists()) {
                    $servicio = Servicio::where('nombre', 'Corte femenino')->where('categoria', 'Cabello')
                        ->where('estado', 'activo')->lockForUpdate()->first();
                    if (! $servicio) {
                        throw new RuntimeException('El servicio de demostración Corte femenino debe estar activo.');
                    }
                    $empleado->servicios()->attach($servicio->id);
                }
                if (! $empleado->servicios()->where('servicios.estado', 'activo')->exists()) {
                    throw new RuntimeException('La ficha ficticia tiene asignaciones existentes, pero ninguna corresponde a un servicio activo.');
                }

                if ($empleado->horarios()->withTrashed()->exists()) {
                    return;
                }

                $creados = 0;
                foreach (config('reservaciones.horario_salon', []) as $dia => $tramos) {
                    foreach ($tramos as [$desde, $hasta]) {
                        if (! DisponibilidadReservacion::dentroDelSalon($dia, $desde.':00', $hasta.':00')) {
                            throw new RuntimeException('Revisa los tramos configurados para el horario del salón.');
                        }
                        $empleado->horarios()->create(['dia_semana' => $dia, 'hora_inicio' => $desde.':00', 'hora_fin' => $hasta.':00']);
                        $creados++;
                    }
                }
                if ($creados === 0) {
                    throw new RuntimeException('Configura el horario del salón antes de preparar la agenda ficticia.');
                }
            }, 3);
        } finally {
            $usuario ? $web->setUser($usuario) : $web->forgetUser();
            Auth::shouldUse($guard);
        }
    }
}
