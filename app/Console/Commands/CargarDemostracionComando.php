<?php

namespace App\Console\Commands;

use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Illuminate\Console\Command;

/**
 * Lo mismo que el botón «Cargar tiendas de demostración», desde la consola.
 * Funciona también en producción: no usa Faker y las tiendas quedan ocultas,
 * salvo con --mostrar, que hace lo del botón «Mostrar tiendas».
 */
class CargarDemostracionComando extends Command
{
    protected $signature = 'demo:cargar {--mostrar : Además las deja activas y en el directorio}';

    protected $description = 'Carga las tres tiendas de demostración (ocultas) si no existen';

    public function handle(ServicioDemostracion $demostracion): int
    {
        if ($demostracion->cargada()) {
            $this->info('Las tiendas de demostración ya estaban cargadas.');
        } else {
            $this->info('Cargando '.implode(', ', DatosDemostracion::slugs()).'…');
            $demostracion->cargar();
            $this->info('Cargadas.');
        }

        if ($this->option('mostrar')) {
            $demostracion->mostrar(true);
            $this->info('Quedaron a la vista, en el directorio.');
        } elseif (! $demostracion->visible()) {
            $this->info('Están ocultas: muéstrelas con --mostrar o desde el botón de demostración de la plataforma.');
        }

        return self::SUCCESS;
    }
}
