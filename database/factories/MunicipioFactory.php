<?php

namespace Database\Factories;

use App\Models\Departamento;
use App\Models\Municipio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Municipio>
 */
class MunicipioFactory extends Factory
{
    protected $model = Municipio::class;

    public function definition(): array
    {
        return [
            'departamento_id' => Departamento::factory(),
            'nombre' => 'Municipio '.fake()->unique()->word(),
            'codigo' => null,
        ];
    }
}
