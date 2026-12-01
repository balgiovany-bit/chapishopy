<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    protected $model = Plan::class;

    public function definition(): array
    {
        return [
            'slug' => 'plan-'.fake()->unique()->lexify('?????'),
            'nombre' => 'Plan '.fake()->word(),
            'descripcion' => fake()->sentence(),
            'precio_mensual' => '199.00',
            'limite_productos' => 100,
            'limite_variantes_producto' => 20,
            'limite_imagenes_producto' => 6,
            'limite_empleados' => 5,
            'limite_campos_propios' => 10,
            'comision_porcentaje' => '3.00',
            'activo' => true,
            'orden' => 0,
        ];
    }

    public function gratuito(): static
    {
        return $this->state(fn () => ['precio_mensual' => '0.00']);
    }
}
