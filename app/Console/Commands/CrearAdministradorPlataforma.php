<?php

namespace App\Console\Commands;

use App\Models\AdministradorPlataforma;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Única forma de crear cuentas de plataforma: no hay registro público ni
 * pantalla para ello. La contraseña se pide sin eco y nunca se imprime.
 */
#[Signature('plataforma:crear-administrador {--nombre= : Nombre completo} {--email= : Correo de acceso}')]
#[Description('Crea una cuenta de administrador de la plataforma')]
class CrearAdministradorPlataforma extends Command
{
    public function handle(): int
    {
        $datos = [
            'nombre' => $this->option('nombre') ?: $this->ask('Nombre completo'),
            'email' => mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Correo electrónico')))),
            'password' => $this->secret('Contraseña (no se mostrará)'),
        ];
        $datos['password_confirmation'] = $this->secret('Confirme la contraseña');

        $validador = Validator::make($datos, [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('administradores_plataforma', 'email')],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $administrador = AdministradorPlataforma::create($validador->safe()->only(['nombre', 'email', 'password']));

        $this->info("Administrador #{$administrador->id} creado. Deberá activar el doble factor en su primer ingreso.");

        return self::SUCCESS;
    }
}
