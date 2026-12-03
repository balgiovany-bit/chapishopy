<?php

namespace App\Console\Commands;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Plataforma\Demostracion\DatosDemostracion;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Console\Command;
use Throwable;

/**
 * Pone las fotos del repositorio (demo:fotos) en las tiendas de ejemplo que se
 * cargaron cuando aún no había fotos, sin volver a sembrar: cambia solo el
 * relleno de los productos y llena la imagen de las categorías principales que
 * no tienen. Solo con el almacén local, que es el que permite saber si una foto
 * tiene archivo. Correrlo dos veces no cambia nada la segunda.
 */
class AplicarFotosDemostracion extends Command
{
    protected $signature = 'demo:aplicar-fotos';

    protected $description = 'Cambia el relleno por las fotos del repositorio en las tiendas de demostración ya cargadas';

    public function handle(AlmacenImagenes $almacen, ContextoTienda $contexto, PreparadorTiendaDemostracion $preparador): int
    {
        if (! $almacen instanceof AlmacenLocal) {
            $this->error('Solo funciona con el almacén local de imágenes (sin Cloudinary): es el que permite saber qué foto es relleno.');

            return self::FAILURE;
        }

        foreach (DatosDemostracion::slugs() as $slug) {
            $tienda = Tienda::where('slug', $slug)->first();
            if ($tienda === null) {
                $this->line("  {$slug}: no está cargada.");

                continue;
            }

            try {
                [$productos, $categorias] = $contexto->ejecutarEn($tienda, fn () => [
                    $preparador->reemplazarRelleno($tienda, $almacen->guardada(...)),
                    $preparador->ponerFotosDeCategorias($tienda),
                ]);
                $this->line("  {$slug}: {$productos} fotos de producto y {$categorias} de categoría puestas.");
            } catch (Throwable $e) {
                report($e);
                $this->error("  {$slug}: no se pudo terminar (".class_basename($e).'). Vuelva a correrlo: sigue donde quedó.');

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
