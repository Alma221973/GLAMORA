<?php

namespace Database\Seeders;

use App\Actions\GestionarValoracion;
use App\Enums\UserRole;
use App\Models\Reservacion;
use App\Models\User;
use App\Models\ValoracionServicio;
use Database\Factories\ValoracionServicioFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FidelidadDemoSeeder extends Seeder
{
    public function run(GestionarValoracion $gestion): void
    {
        $db = DB::connection();
        $local = app()->isLocal() && $db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'glamora'
            && $db->getConfig('host') === '127.0.0.1' && (int) $db->getConfig('port') === 3307;
        $pruebas = app()->runningUnitTests() && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if (! $local && ! $pruebas) {
            throw new RuntimeException('Usa MySQL glamora local o SQLite en memoria.');
        }

        $guard = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuario = $web->user();
        try {
            $db->transaction(function () use ($web, $gestion) {
                $actor = User::where('email', 'admin@glamora.test')->where('role', UserRole::Administrador->value)
                    ->lockForUpdate()->firstOrFail();
                Auth::shouldUse('web');
                $web->setUser($actor);

                $citas = Reservacion::where('estado', 'completada')->where('clave_solicitud', 'like', '6c47803b-a7d6-4588-b7a2-%')
                    ->whereHas('cliente', fn ($q) => $q->where('correo_contacto', 'like', 'glamora-demo-%@example.test')->whereNull('user_id'))
                    ->with(['cliente', 'detalles'])->orderBy('id')->get();
                foreach ($citas as $cita) {
                    foreach ($cita->detalles->unique('servicio_id') as $detalle) {
                        if (ValoracionServicio::withTrashed()->where('reservacion_id', $cita->id)
                            ->where('servicio_id', $detalle->servicio_id)->exists()) {
                            continue;
                        }

                        $datos = ValoracionServicioFactory::new()->raw();
                        unset($datos['estado']);
                        $gestion->crear($cita->cliente, $datos + [
                            'reservacion_id' => $cita->id, 'servicio_id' => $detalle->servicio_id,
                        ]);
                    }
                }
            }, 3);
        } finally {
            $usuario ? $web->setUser($usuario) : $web->forgetUser();
            Auth::shouldUse($guard);
        }
    }
}
