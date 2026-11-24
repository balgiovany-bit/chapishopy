<?php

namespace Database\Factories;

use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Autenticacion\ServicioDosFactores;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Contraseña de todas las cuentas de prueba. */
    public const CONTRASENA = 'Contrasena-Prueba-2026';

    protected static ?string $password;

    /** Recarga desde la base para tener todas las columnas, como en una petición real. */
    public function configure(): static
    {
        return $this->afterCreating(fn ($modelo) => $modelo->refresh());
    }

    public function definition(): array
    {
        return [
            'tienda_id' => Tienda::factory(),
            'nombre' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make(self::CONTRASENA),
            'rol' => RolUsuario::Empleado,
            'activo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function dueno(): static
    {
        return $this->state(fn () => ['rol' => RolUsuario::Dueno]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }

    public function conDosFactores(?string $secreto = null): static
    {
        return $this->state(function () use ($secreto) {
            $servicio = app(ServicioDosFactores::class);

            return [
                'dos_factores_secreto' => $secreto ?? $servicio->generarSecreto(),
                'dos_factores_codigos_recuperacion' => [],
                'dos_factores_confirmado_en' => now(),
            ];
        });
    }
}
