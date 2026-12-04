<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenListable;
use App\Servicios\Contenido\ServicioImagenesHuerfanas;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Borra del almacén las imágenes que se subieron al editor y nunca se
 * guardaron. Sin --confirmar solo las muestra. Las tiendas retiradas no se
 * revisan: si se restauran, sus imágenes siguen ahí.
 */
#[Signature('imagenes:huerfanas {--dias=7 : Antigüedad mínima de la imagen} {--confirmar : Borrarlas de verdad}')]
#[Description('Busca (y con --confirmar borra) las imágenes del editor que ninguna tienda usa')]
class LimpiarImagenesHuerfanas extends Command
{
    public function handle(AlmacenImagenes $almacen, ServicioImagenesHuerfanas $huerfanas): int
    {
        if (! $almacen instanceof AlmacenListable) {
            $this->info('El almacén de imágenes actual no permite listar sus archivos: no se revisó nada.');

            return self::SUCCESS;
        }

        $limite = now()->toImmutable()->subDays(max(0, (int) $this->option('dias')));
        $encontradas = 0;
        $borradas = 0;

        foreach (Tienda::query()->orderBy('id')->get(['id', 'slug']) as $tienda) {
            foreach ($huerfanas->buscar($almacen, $tienda, $limite) as $publicId) {
                $encontradas++;
                $this->line("  {$tienda->slug}: {$publicId}");
                if ($this->option('confirmar')) {
                    $almacen->eliminar($publicId);
                    $borradas++;
                }
            }
        }

        if (! $this->option('confirmar')) {
            $this->info("Huérfanas: {$encontradas}. No se borró nada; para borrarlas agregue --confirmar.");

            return self::SUCCESS;
        }

        Log::info('Imágenes huérfanas borradas', ['cantidad' => $borradas]);
        $this->info("Borradas: {$borradas}.");

        return self::SUCCESS;
    }
}
