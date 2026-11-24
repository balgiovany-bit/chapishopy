<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Catálogo inicial de planes. Seguro de ejecutar en producción: no duplica. */
class PlanesSeeder extends Seeder
{
    public function run(): void
    {
        $planes = [
            [
                'codigo' => 'emprendedor',
                'nombre' => 'Emprendedor',
                'descripcion' => 'Para empezar a vender en línea.',
                'precio_mensual' => '149.00',
                'limite_productos' => 50,
                'limite_variantes' => 300,
                'limite_usuarios' => 2,
                'dias_prueba' => 14,
            ],
            [
                'codigo' => 'crecimiento',
                'nombre' => 'Crecimiento',
                'descripcion' => 'Para comercios con catálogo amplio y equipo.',
                'precio_mensual' => '349.00',
                'limite_productos' => 500,
                'limite_variantes' => 5000,
                'limite_usuarios' => 6,
                'dias_prueba' => 0,
            ],
            [
                'codigo' => 'empresa',
                'nombre' => 'Empresa',
                'descripcion' => 'Sin límites de catálogo ni de usuarios.',
                'precio_mensual' => '899.00',
                'limite_productos' => null,
                'limite_variantes' => null,
                'limite_usuarios' => null,
                'dias_prueba' => 0,
            ],
        ];

        foreach ($planes as $plan) {
            Plan::updateOrCreate(['codigo' => $plan['codigo']], $plan + ['activo' => true]);
        }
    }
}
