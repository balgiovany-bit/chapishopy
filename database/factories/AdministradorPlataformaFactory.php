<?php

namespace Database\Factories;

use App\Models\AdministradorPlataforma;
use App\Servicios\Autenticacion\ServicioDosFactores;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<AdministradorPlataforma>
 */
class AdministradorPlataformaFactory extends Factory
{
    protected $model = AdministradorPlataforma::class;

    protected static ?string $password;

    /** Recarga desde la base para tener todas las columnas, como en una petición real. */
    public function configure(): static
    {
        return $this->afterCreating(fn ($modelo) => $modelo->refresh());
    }

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make(UserFactory::CONTRASENA),
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function conDosFactores(?string $secreto = null): static
    {
        return $this->state(function () use ($secreto) {
            return [
                'dos_factores_secreto' => $secreto ?? app(ServicioDosFactores::class)->generarSecreto(),
                'dos_factores_codigos_recuperacion' => [],
                'dos_factores_confirmado_at' => now(),
            ];
        });
    }
}
