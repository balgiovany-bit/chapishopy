<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Los tres planes del diseño v2. Seguro de ejecutar en producción: no duplica.
 * Los precios de Emprendedor y Comercio son provisionales: el diseño no los fija.
 */
class PlanesSeeder extends Seeder
{
    public function run(): void
    {
        $planes = [
            [
                'slug' => 'gratis',
                'nombre' => 'Gratis',
                'descripcion' => 'Para probar la plataforma con un catálogo pequeño.',
                'precio_mensual' => '0.00',
                'limite_productos' => 20,
                'limite_variantes_producto' => 3,
                'limite_imagenes_producto' => 2,
                'limite_empleados' => 1,
                'comision_porcentaje' => '5.00',
                'orden' => 1,
            ],
            [
                'slug' => 'emprendedor',
                'nombre' => 'Emprendedor',
                'descripcion' => 'Para comercios que ya venden y quieren crecer en línea.',
                'precio_mensual' => '149.00',
                'limite_productos' => 300,
                'limite_variantes_producto' => 20,
                'limite_imagenes_producto' => 6,
                'limite_empleados' => 3,
                'comision_porcentaje' => '3.00',
                'orden' => 2,
            ],
            [
                'slug' => 'comercio',
                'nombre' => 'Comercio',
                'descripcion' => 'Catálogo sin límite y equipo completo.',
                'precio_mensual' => '449.00',
                'limite_productos' => null,
                'limite_variantes_producto' => null,
                'limite_imagenes_producto' => 10,
                'limite_empleados' => 10,
                'comision_porcentaje' => '1.50',
                'orden' => 3,
            ],
        ];

        foreach ($planes as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan + ['activo' => true]);
        }
    }
}
