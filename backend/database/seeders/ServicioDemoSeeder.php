<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ServicioDemoSeeder extends Seeder
{
    public function run(): void
    {
        $conexion = (new Servicio)->getConnection();
        $esLocal = app()->isLocal() && $conexion->getDriverName() === 'mysql' && $conexion->getDatabaseName() === 'glamora'
            && $conexion->getConfig('host') === '127.0.0.1' && (int) $conexion->getConfig('port') === 3307;
        $esPrueba = app()->runningUnitTests() && $conexion->getDriverName() === 'sqlite' && $conexion->getDatabaseName() === ':memory:';

        if (! $esLocal && ! $esPrueba) {
            throw new RuntimeException('El seeder requiere MySQL glamora local o SQLite en memoria para pruebas.');
        }

        $guardOriginal = Auth::getDefaultDriver();
        $web = Auth::guard('web');
        $usuarioOriginal = $web->user();

        try {
            $conexion->transaction(function () use ($web): void {
                $actor = User::query()->where('email', 'admin@glamora.test')
                    ->where('role', UserRole::Administrador->value)->lockForUpdate()->first();

                if (! $actor) {
                    throw new RuntimeException('Se requiere la cuenta administrativa local admin@glamora.test para auditar el seeder.');
                }

                Auth::shouldUse('web');
                $web->setUser($actor);

                $servicios = [
                    ['Corte femenino', 'Cabello', 'Un corte pensado para tu textura y tu forma de llevar el cabello, con un acabado ligero y natural.', '350.00', 45, 'corte-femenino.jpg'],
                    ['Corte y brushing', 'Cabello', 'Un corte personalizado y un brushing pulido que aporta movimiento y brillo.', '550.00', 75, 'corte-brushing.jpg'],
                    ['Balayage Premium', 'Cabello', 'Reflejos aplicados a mano para iluminar el cabello con una transición suave y matices a medida.', '1800.00', 180, 'balayage-premium.jpg'],
                    ['Tratamiento capilar', 'Cabello', 'Un ritual de lavado y mascarilla nutritiva para devolver suavidad y brillo al cabello.', '650.00', 60, 'tratamiento-capilar.jpg'],
                    ['Manicura clásica', 'Uñas', 'Lima, cuidado de cutículas y esmalte tradicional para un acabado limpio y elegante.', '250.00', 40, 'manicura-clasica.jpg'],
                    ['Manicura semipermanente', 'Uñas', 'Preparación delicada y esmaltado en gel con un color uniforme y un acabado brillante.', '450.00', 60, 'manicura-semipermanente.jpg'],
                    ['Pedicura Spa', 'Uñas', 'Un momento de descanso con exfoliación, cuidado de uñas e hidratación de los pies.', '500.00', 60, 'pedicura-spa.jpg'],
                    ['Uñas acrílicas', 'Uñas', 'Extensiones esculpidas con forma y longitud a elección, terminadas con el color que prefieras.', '750.00', 120, 'unas-acrilicas.jpg'],
                    ['Maquillaje social', 'Maquillaje', 'Un maquillaje que realza tus rasgos y acompaña tu estilo para cenas, fiestas y eventos.', '950.00', 75, 'maquillaje-social.jpg'],
                    ['Maquillaje de novia', 'Maquillaje', 'Un maquillaje luminoso y equilibrado, pensado para acompañarte durante la celebración y lucir bien en fotos.', '1800.00', 120, 'maquillaje-novia.jpg'],
                    ['Limpieza facial profunda', 'Facial', 'Limpieza, exfoliación y mascarilla seleccionadas según tu piel para una sensación fresca y suave.', '700.00', 75, 'limpieza-facial.jpg'],
                    ['Hidratación facial', 'Facial', 'Un cuidado con mascarilla hidratante y masaje suave para dejar la piel fresca y confortable.', '550.00', 50, 'hidratacion-facial.jpg'],
                    ['Diseño de cejas', 'Mirada', 'Perfilado cuidadoso que define la forma de las cejas y respeta su expresión natural.', '250.00', 30, 'diseno-cejas.jpg'],
                    ['Lifting de pestañas', 'Mirada', 'Realce de las pestañas naturales para definir su curvatura y abrir visualmente la mirada.', '650.00', 60, 'lifting-pestanas.jpg'],
                    ['Peinado de ocasión', 'Cabello', 'Ondas o recogido a medida que armoniza con tu atuendo y el estilo de la ocasión.', '650.00', 60, 'peinado-ocasion.jpg'],
                ];

                foreach ($servicios as [$nombre, $categoria, $descripcion, $precio, $duracion, $archivo]) {
                    if (Servicio::withTrashed()->where('nombre', $nombre)->where('categoria', $categoria)->exists()) {
                        continue;
                    }

                    $contenido = file_get_contents(__DIR__.'/assets/servicios/'.$archivo);
                    if ($contenido === false) {
                        throw new RuntimeException("No se pudo leer la fotografía de demostración {$archivo}.");
                    }

                    $ruta = 'servicios/'.Str::uuid().'.jpg';
                    if (! Storage::disk('local')->put($ruta, $contenido)) {
                        throw new RuntimeException("No se pudo guardar la fotografía de demostración {$archivo}.");
                    }

                    $servicio = Servicio::factory()->make([
                        'nombre' => $nombre, 'categoria' => $categoria, 'descripcion' => $descripcion,
                        'precio' => $precio, 'duracion_minutos' => $duracion, 'estado' => 'activo',
                    ]);
                    $servicio->imagen_ruta = $ruta;
                    $servicio->save();
                }
            });
        } finally {
            $usuarioOriginal ? $web->setUser($usuarioOriginal) : $web->forgetUser();
            Auth::shouldUse($guardOriginal);
        }
    }
}
