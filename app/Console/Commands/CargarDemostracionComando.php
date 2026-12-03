<?php

namespace App\Console\Commands;

use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Illuminate\Console\Command;

/**
 * Lo mismo que el botón «Cargar tiendas de demostración», desde la consola.
 * Funciona también en producción: no usa Faker y las tiendas quedan ocultas.
 */
class CargarDemostracionComando extends Command
{
    protected $signature = 'demo:cargar';

    protected $description = 'Carga las tres tiendas de demostración (ocultas) si no existen';

    public function handle(ServicioDemostracion $demostracion): int
    {
        if ($demostracion->cargada()) {
            $this->info('Las tiendas de demostración ya estaban cargadas.');

            return self::SUCCESS;
        }

        $this->info('Cargando '.implode(', ', DatosDemostracion::slugs()).'…');
        $demostracion->cargar();
        $this->info('Listo. Quedaron ocultas: muéstrelas desde el botón de demostración de la plataforma.');

        return self::SUCCESS;
    }
}
