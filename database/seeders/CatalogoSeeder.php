<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use Illuminate\Database\Seeder;

/**
 * Catálogo de ejemplo por tienda: los productos propios de su rubro
 * (DatosDemostracion), en categorías con subcategorías, con stock suficiente
 * para probar compras, algunos en oferta y otros con opciones. Lo arma
 * PreparadorTiendaDemostracion con los mismos servicios que usa el panel.
 */
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $contexto = app(ContextoTienda::class);
        $preparador = app(PreparadorTiendaDemostracion::class);

        Tienda::with(['dueno', 'suscripcionVigente.plan'])->get()->each(function (Tienda $tienda) use ($contexto, $preparador) {
            $dueno = $tienda->dueno;

            if ($dueno === null || $dueno->rol !== RolUsuario::Dueno) {
                return;
            }

            $contexto->ejecutarEn($tienda, fn () => $preparador->catalogo($tienda, $dueno));
        });
    }
}
