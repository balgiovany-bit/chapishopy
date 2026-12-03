<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Servicios\Plataforma\Demostracion\AparienciaDemostracion;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use Illuminate\Console\Command;
use Throwable;

/**
 * Se corre en el servidor después de desplegar: pone en las tiendas de ejemplo
 * la apariencia que guardó demo:guardar-apariencia. Solo toca la apariencia,
 * la portada y el punto del mapa; catálogo, pedidos y clientes no cambian.
 */
class AplicarAparienciaDemostracion extends Command
{
    protected $signature = 'demo:aplicar-apariencia';

    protected $description = 'Pone en las tiendas de demostración la apariencia guardada en el repositorio';

    public function handle(AparienciaDemostracion $apariencia): int
    {
        foreach (DatosDemostracion::slugs() as $slug) {
            $tienda = Tienda::where('slug', $slug)->first();
            if ($tienda === null || ! AparienciaDemostracion::existe($slug)) {
                $this->line("  {$slug}: ".($tienda === null ? 'no está cargada.' : 'no hay apariencia guardada.'));

                continue;
            }

            try {
                $apariencia->aplicar($tienda);
                $this->line("  {$slug}: apariencia aplicada.");
            } catch (Throwable $e) {
                report($e);
                $this->error("  {$slug}: no se pudo aplicar (".class_basename($e).').');

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
