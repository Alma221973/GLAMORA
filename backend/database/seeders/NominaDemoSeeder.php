<?php

namespace Database\Seeders;

use App\Actions\GestionarNomina;
use App\Enums\UserRole;
use App\Models\CondicionSalarial;
use App\Models\Empleado;
use App\Models\Nomina;
use App\Models\PeriodoNomina;
use App\Models\User;
use Database\Factories\CondicionSalarialFactory;
use Database\Factories\PeriodoNominaFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NominaDemoSeeder extends Seeder
{
    public function run(GestionarNomina $gestion): void
    {
        $db = DB::connection();
        $local = app()->isLocal() && $db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'glamora'
            && $db->getConfig('host') === '127.0.0.1' && (int) $db->getConfig('port') === 3307;
        $pruebas = app()->runningUnitTests() && $db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:';
        if (! $local && ! $pruebas) {
            throw new RuntimeException('Usa exclusivamente MySQL glamora local o SQLite en memoria.');
        }

        $guard = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuario = $web->user();

        try {
            $db->transaction(function () use ($web, $gestion) {
                $actor = User::where('email', 'admin@glamora.test')->where('role', UserRole::Administrador->value)
                    ->lockForUpdate()->firstOrFail();
                $correos = array_map(fn ($i) => sprintf('glamora-empleado-demo-%02d@example.test', $i), range(1, 12));
                $empleados = Empleado::whereIn('correo_contacto', $correos)->whereNull('user_id')->where('estado', 'activo')
                    ->orderBy('id')->lockForUpdate()->get();
                if ($empleados->count() !== 12 || $empleados->pluck('correo_contacto')->unique()->count() !== 12) {
                    throw new RuntimeException('Se requieren los 12 empleados ficticios activos, con sus correos de muestra y sin cuenta vinculada.');
                }
                Auth::shouldUse('web');
                $web->setUser($actor);

                $periodos = [];
                foreach ([['2030-01-01', '2030-01-31'], ['2030-02-01', '2030-02-28']] as [$inicio, $fin]) {
                    $periodo = PeriodoNomina::withTrashed()->whereDate('fecha_inicio', $inicio)->whereDate('fecha_fin', $fin)->lockForUpdate()->first();
                    if ($periodo && ($periodo->trashed() || $periodo->created_by !== $actor->id
                        || ! $periodo->nominas()->withTrashed()->lockForUpdate()->first()
                        || $periodo->nominas()->withTrashed()->whereNotIn('empleado_id', $empleados->modelKeys())->lockForUpdate()->first())) {
                        throw new RuntimeException('Un período reservado para la demostración está archivado o tiene registros ajenos.');
                    }
                    $periodos[] = $periodo ?? PeriodoNominaFactory::new()->create(['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
                }

                foreach ($empleados as $i => $empleado) {
                    $faltan = collect($periodos)->reject(fn ($periodo) => Nomina::withTrashed()
                        ->where('empleado_id', $empleado->id)->where('periodo_nomina_id', $periodo->id)->exists());
                    if ($faltan->isEmpty()) {
                        continue;
                    }

                    $tieneHistorial = CondicionSalarial::withTrashed()->where('empleado_id', $empleado->id)->lockForUpdate()->first();
                    if (! $tieneHistorial) {
                        CondicionSalarialFactory::new()->create([
                            'empleado_id' => $empleado->id, 'salario_por_periodo' => (string) (5000 + 125 * $i).'.00',
                        ]);
                    }

                    foreach ($faltan as $periodo) {
                        $gestion->generar([
                            'empleado_id' => $empleado->id, 'periodo_nomina_id' => $periodo->id,
                            'base_comisionable' => (string) (1200 + $i * 75).'.00', 'deducciones' => $i % 2 ? '75.00' : '0.00',
                            'motivo_deduccion' => $i % 2 ? 'Deducción ficticia de demostración' : null,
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
