<?php

namespace Database\Factories;

use App\Enums\EstadoTienda;
use App\Enums\RegimenFiscal;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Multitienda\ContextoTienda;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tienda>
 */
class TiendaFactory extends Factory
{
    protected $model = Tienda::class;

    /**
     * Como en el alta real, toda tienda nace con su apariencia. Después se
     * recarga desde la base para tener todas las columnas.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Tienda $tienda) {
            app(ContextoTienda::class)->ejecutarEn($tienda, fn () => TiendaApariencia::create([]));
            $tienda->refresh();
        });
    }

    public function definition(): array
    {
        $nombre = fake()->unique()->company();

        return [
            'nombre' => $nombre,
            'slug' => Str::limit(Str::slug($nombre), 50, '').'-'.Str::lower(Str::random(4)),
            'estado' => EstadoTienda::Activa,
            'email' => fake()->companyEmail(),
            'regimen_fiscal' => RegimenFiscal::General,
            'telefono' => fake()->numerify('########'),
        ];
    }

    public function borrador(): static
    {
        return $this->state(fn () => ['estado' => EstadoTienda::Borrador]);
    }

    public function suspendida(): static
    {
        return $this->state(fn () => ['estado' => EstadoTienda::Suspendida]);
    }
}
