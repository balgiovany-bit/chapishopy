<?php

namespace Database\Factories;

use App\Enums\EstadoSuscripcion;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Suscripcion>
 */
class SuscripcionFactory extends Factory
{
    protected $model = Suscripcion::class;

    public function definition(): array
    {
        return [
            'tienda_id' => Tienda::factory(),
            'plan_id' => Plan::factory(),
            'estado' => EstadoSuscripcion::Activa,
            'inicia_en' => now()->subDays(5),
            'vence_en' => now()->addMonth(),
        ];
    }

    public function vencida(): static
    {
        return $this->state(fn () => [
            'estado' => EstadoSuscripcion::Activa,
            'inicia_en' => now()->subMonths(2),
            'vence_en' => now()->subDay(),
        ]);
    }
}
