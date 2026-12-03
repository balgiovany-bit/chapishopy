<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Plataforma\Demostracion\AparienciaDemostracion;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use Illuminate\Console\Command;

/**
 * Se corre en local: copia al repositorio (database/demo/apariencia) cómo se
 * ven las tres tiendas de ejemplo, para llevarlo a internet con
 * demo:aplicar-apariencia. Volver a correrlo reemplaza lo guardado.
 */
class GuardarAparienciaDemostracion extends Command
{
    protected $signature = 'demo:guardar-apariencia';

    protected $description = 'Guarda en el repositorio la apariencia de las tiendas de demostración de esta base';

    public function handle(AlmacenImagenes $almacen, AparienciaDemostracion $apariencia): int
    {
        if (! $almacen instanceof AlmacenLocal) {
            $this->error('Solo funciona con el almacén local de imágenes: las copia del disco.');

            return self::FAILURE;
        }

        foreach (DatosDemostracion::slugs() as $slug) {
            $tienda = Tienda::where('slug', $slug)->first();
            if ($tienda === null) {
                $this->line("  {$slug}: no está en esta base.");

                continue;
            }
            $imagenes = $apariencia->guardar($tienda);
            $this->line("  {$slug}: guardada, con {$imagenes} imágenes.");
        }

        return self::SUCCESS;
    }
}
