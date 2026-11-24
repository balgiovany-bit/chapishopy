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
            'codigo' => 'plan-'.fake()->unique()->lexify('?????'),
            'nombre' => 'Plan '.fake()->word(),
            'descripcion' => fake()->sentence(),
            'precio_mensual' => '199.00',
            'limite_productos' => 100,
            'limite_variantes' => 500,
            'limite_usuarios' => 5,
            'dias_prueba' => 0,
            'activo' => true,
        ];
    }
}
