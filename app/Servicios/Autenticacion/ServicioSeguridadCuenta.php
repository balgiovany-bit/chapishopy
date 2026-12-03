<?php

namespace App\Servicios\Autenticacion;

use App\Enums\EventoAuditoria;
use App\Enums\MotivoCierreSesion;
use App\Enums\TipoCorreo;
use App\Models\AdministradorPlataforma;
use App\Models\User;
use App\Notifications\ContrasenaPlataformaCambiada;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Contraseña y doble factor de las cuentas de panel y de plataforma.
 */
class ServicioSeguridadCuenta
{
    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDosFactores $dosFactores,
        private readonly ServicioSesionesAcceso $sesionesAcceso,
    ) {}

    public function cambiarContrasena(User|AdministradorPlataforma $usuario, string $nueva, Request $request): void
    {
        $usuario->forceFill([
            'password' => $nueva,
            'remember_token' => Str::random(60),
        ]);
        if ($usuario instanceof User) {
            $usuario->contrasena_temporal_at = null;
        }
        $usuario->save();

        // Rotación de sesión. Las demás sesiones de la cuenta quedan inválidas
        // en su siguiente petición por el middleware auth.session.
        $request->session()->regenerate();
        $this->sesionesAcceso->cerrarLasDemas($usuario instanceof User ? 'web' : 'plataforma', $usuario, $request, MotivoCierreSesion::CambioContrasena);

        $this->auditoria->registrar(EventoAuditoria::ContrasenaCambiada, $usuario, actor: $usuario);
    }

    /**
     * @param  array{email: string, password: string, token: string}  $credenciales
     * @return string Estado del broker de contraseñas.
     */
    public function restablecerContrasena(array $credenciales): string
    {
        return Password::broker('users')->reset($credenciales, function (User $usuario, string $password) {
            $usuario->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                // El enlace de invitación es el mismo que el de restablecimiento.
                'invitacion_aceptada_at' => $usuario->invitacion_aceptada_at ?? now(),
                // Si soporte le había puesto una temporal, ya eligió la suya.
                'contrasena_temporal_at' => null,
            ])->save();

            event(new PasswordReset($usuario));
            $this->sesionesAcceso->cerrarLasDemas('web', $usuario, request(), MotivoCierreSesion::CambioContrasena);

            $this->auditoria->registrar(EventoAuditoria::ContrasenaRestablecida, $usuario, actor: $usuario);
        });
    }

    /**
     * Envía el enlace de «¿Olvidó su contraseña?» a una cuenta de plataforma
     * activa. Sin cuenta, o desactivada, no pasa nada: quien pregunta recibe la
     * misma respuesta en los dos casos.
     */
    public function enviarEnlacePlataforma(string $email): void
    {
        Password::broker('plataforma')->sendResetLink(['email' => $email, 'activo' => true]);
    }

    /**
     * Cambia la contraseña de una cuenta de plataforma con el enlace del correo.
     * El doble factor no se toca: para entrar se sigue pidiendo.
     *
     * @param  array{email: string, password: string, token: string}  $credenciales
     * @return string Estado del broker de contraseñas.
     */
    public function restablecerContrasenaPlataforma(array $credenciales): string
    {
        return Password::broker('plataforma')->reset($credenciales + ['activo' => true], function (AdministradorPlataforma $admin, string $password) {
            // El remember_token nuevo y la contraseña nueva cierran sus otras sesiones (auth.session).
            $admin->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();

            event(new PasswordReset($admin));
            $this->sesionesAcceso->cerrarLasDemas('plataforma', $admin, request(), MotivoCierreSesion::CambioContrasena);

            $this->auditoria->registrar(EventoAuditoria::ContrasenaRestablecida, $admin, actor: $admin, guard: 'plataforma');
            $admin->notify(new ContrasenaPlataformaCambiada);
        });
    }

    /** Genera (una sola vez) el secreto pendiente de confirmar y lo devuelve. */
    public function prepararDosFactores(User|AdministradorPlataforma $usuario): string
    {
        // Si ya hay un secreto pendiente se conserva, para que recargar la
        // página no invalide lo que el usuario ya escaneó.
        if ($usuario->dos_factores_secreto === null) {
            $usuario->forceFill([
                'dos_factores_secreto' => $this->dosFactores->generarSecreto(),
                'dos_factores_confirmado_at' => null,
                'dos_factores_codigos_recuperacion' => null,
                'dos_factores_ultimo_paso' => null,
            ])->save();
        }

        return $usuario->dos_factores_secreto;
    }

    /**
     * Confirma el doble factor con un código de la aplicación.
     *
     * @return list<string> Códigos de recuperación en claro, para mostrarlos una vez.
     *
     * @throws ValidationException
     */
    public function activarDosFactores(User|AdministradorPlataforma $usuario, string $codigo): array
    {
        if ($usuario->tieneDosFactoresActivos() || $usuario->dos_factores_secreto === null) {
            throw ValidationException::withMessages(['codigo' => 'Recargue la página e intente de nuevo.']);
        }

        $paso = $this->dosFactores->verificarCodigo($usuario->dos_factores_secreto, trim($codigo));

        if ($paso === null) {
            throw ValidationException::withMessages(['codigo' => 'El código no coincide. Revise la hora de su teléfono e intente de nuevo.']);
        }

        $codigos = $this->dosFactores->generarCodigosRecuperacion();

        $usuario->forceFill([
            'dos_factores_confirmado_at' => now(),
            'dos_factores_ultimo_paso' => $paso,
            'dos_factores_codigos_recuperacion' => $this->dosFactores->hashesDeCodigos($codigos),
        ])->save();

        $this->auditoria->registrar(EventoAuditoria::DosFactoresActivado, $usuario, actor: $usuario);

        return $codigos;
    }

    /** @return list<string> */
    public function regenerarCodigos(User|AdministradorPlataforma $usuario): array
    {
        $codigos = $this->dosFactores->generarCodigosRecuperacion();

        $usuario->forceFill([
            'dos_factores_codigos_recuperacion' => $this->dosFactores->hashesDeCodigos($codigos),
        ])->save();

        $this->auditoria->registrar(EventoAuditoria::CodigosRecuperacionRegenerados, $usuario, actor: $usuario);

        return $codigos;
    }

    /** Descarta un secreto aún no confirmado para empezar con uno nuevo. */
    public function reiniciarSecretoPendiente(User|AdministradorPlataforma $usuario): void
    {
        if ($usuario->tieneDosFactoresActivos()) {
            return;
        }

        $usuario->forceFill(['dos_factores_secreto' => $this->dosFactores->generarSecreto()])->save();
    }

    /**
     * Soporte reinicia el doble factor de alguien que perdió el teléfono y sus
     * códigos de recuperación. En su próximo ingreso deberá configurarlo de
     * nuevo (ExigirDosFactores). Queda en la auditoría con el motivo y quién
     * lo hizo; la contraseña no cambia.
     */
    public function reiniciarDosFactoresPorSoporte(User $usuario, AdministradorPlataforma $administrador, string $motivo): void
    {
        $usuario->forceFill([
            'dos_factores_secreto' => null,
            'dos_factores_confirmado_at' => null,
            'dos_factores_codigos_recuperacion' => null,
            'dos_factores_ultimo_paso' => null,
        ])->save();

        $this->auditoria->registrar(
            EventoAuditoria::DosFactoresDesactivado,
            $usuario,
            ['motivo' => $motivo, 'por_soporte' => true],
            tiendaId: $usuario->tienda_id,
            actor: $administrador,
            guard: 'plataforma',
        );
    }

    /**
     * Rescate de un dueño o empleado que no puede recuperar su contraseña por
     * correo. Lo hace el superadministrador tras verificar su identidad: pone
     * una contraseña temporal (que el usuario debe cambiar al entrar), reinicia
     * su doble factor y cierra sus sesiones abiertas. El motivo queda en la
     * bitácora; la contraseña, en ningún lado más que en la columna con hash.
     */
    public function restablecerPorSoporte(User $usuario, AdministradorPlataforma $administrador, string $motivo, string $temporal): void
    {
        DB::transaction(function () use ($usuario, $administrador, $motivo, $temporal) {
            $usuario->forceFill([
                'password' => $temporal,
                'remember_token' => Str::random(60),
                'contrasena_temporal_at' => now(),
                'dos_factores_secreto' => null,
                'dos_factores_confirmado_at' => null,
                'dos_factores_codigos_recuperacion' => null,
                'dos_factores_ultimo_paso' => null,
            ])->save();

            $this->auditoria->registrar(
                EventoAuditoria::ContrasenaRestablecida,
                $usuario,
                ['motivo' => $motivo, 'por_soporte' => true, 'dos_factores_reiniciado' => true],
                tiendaId: $usuario->tienda_id,
                actor: $administrador,
                guard: 'plataforma',
            );

            ServicioCorreos::encolar(TipoCorreo::ContrasenaRestablecida, $usuario->tienda_id, $usuario->id);
        });
    }

    /**
     * @throws ValidationException
     */
    public function desactivarDosFactores(User|AdministradorPlataforma $usuario): void
    {
        if ($usuario->exigeDosFactores()) {
            throw ValidationException::withMessages(['codigo' => 'Su cuenta está obligada a usar doble factor.']);
        }

        $usuario->forceFill([
            'dos_factores_secreto' => null,
            'dos_factores_confirmado_at' => null,
            'dos_factores_codigos_recuperacion' => null,
            'dos_factores_ultimo_paso' => null,
        ])->save();

        $this->auditoria->registrar(EventoAuditoria::DosFactoresDesactivado, $usuario, actor: $usuario);
    }
}
