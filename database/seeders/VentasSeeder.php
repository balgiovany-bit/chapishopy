<?php

namespace Database\Seeders;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Configuración de ventas de ejemplo: tarifas de envío, puntos de retiro,
 * cobros y dos cupones por tienda, creados con los mismos servicios del panel.
 * Idempotente: no duplica nada si se vuelve a correr. Solo desarrollo.
 */
class VentasSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de ventas de ejemplo no se cargan en producción.');
        }

        $contexto = app(ContextoTienda::class);
        $preparador = app(PreparadorTiendaDemostracion::class);

        Tienda::orderBy('id')->get()->each(
            fn (Tienda $tienda) => $contexto->ejecutarEn($tienda, fn () => $preparador->ventas($tienda))
        );
    }
}
