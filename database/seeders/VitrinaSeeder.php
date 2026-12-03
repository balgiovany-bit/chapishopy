<?php

namespace Database\Seeders;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Vitrinas de ejemplo: cada tienda con su plantilla, sus colores, un producto
 * destacado y sus páginas de envíos y devoluciones. Idempotente. Solo desarrollo.
 */
class VitrinaSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Las vitrinas de ejemplo no se cargan en producción.');
        }

        $contexto = app(ContextoTienda::class);
        $preparador = app(PreparadorTiendaDemostracion::class);

        Tienda::orderBy('id')->get()->each(
            fn (Tienda $tienda, int $indice) => $contexto->ejecutarEn($tienda, fn () => $preparador->vitrina($tienda, $indice))
        );
    }
}
