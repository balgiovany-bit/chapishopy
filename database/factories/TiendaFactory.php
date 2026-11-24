<?php

namespace Database\Factories;

use App\Enums\EstadoTienda;
use App\Models\Tienda;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tienda>
 */
class TiendaFactory extends Factory
{
    protected $model = Tienda::class;

    /** Recarga desde la base para tener todas las columnas, como en una petición real. */
    public function configure(): static
    {
        return $this->afterCreating(fn ($modelo) => $modelo->refresh());
    }

    public function definition(): array
    {
        $nombre = fake()->unique()->company();

        return [
            'nombre' => $nombre,
            'slug' => Str::limit(Str::slug($nombre), 50, '').'-'.Str::lower(Str::random(4)),
            'estado' => EstadoTienda::Activa,
            'correo_contacto' => fake()->companyEmail(),
            'telefono' => fake()->numerify('########'),
        ];
    }

    public function suspendida(): static
    {
        return $this->state(fn () => ['estado' => EstadoTienda::Suspendida]);
    }
}
