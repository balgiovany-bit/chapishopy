<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Cliente es un modelo operativo: se crea dentro de ContextoTienda::ejecutarEn().
 *
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make(UserFactory::CONTRASENA),
            'telefono' => fake()->numerify('5#######'),
            'nit' => null,
            'email_verified_at' => now(),
            'acepta_marketing' => fake()->boolean(),
        ];
    }
}
