<?php

namespace App\Servicios\Autenticacion;

use App\Enums\EventoAuditoria;
use App\Models\AdministradorPlataforma;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Inicio de sesión común a los guards "web" y "plataforma".
 *
 * Cada guard consulta solo su propio proveedor, así que las credenciales de un
 * guard nunca sirven en otro. Si la cuenta tiene doble factor, la sesión no se
 * abre hasta superar el desafío.
 */
class ServicioInicioSesion
{
    public const SESION_PENDIENTE = 'dos_factores.pendiente';

    private const INTENTOS_PERMITIDOS = 5;

    private const MINUTOS_DESAFIO = 5;

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioDosFactores $dosFactores,
        private readonly ServicioSesionesAcceso $sesionesAcceso,
    ) {}

    /**
     * @return bool true si falta superar el desafío de doble factor.
     *
     * @throws ValidationException
     */
    public function intentar(string $guard, string $email, string $password, Request $request): bool
    {
        $llave = $this->llaveLimite('inicio', $guard, $email, $request);
        $this->asegurarSinBloqueo($llave, $request, 'email');

        $proveedor = Auth::guard($guard)->getProvider();
        $usuario = $proveedor->retrieveByCredentials(['email' => $email]);

        if ($usuario) {
            $valido = $proveedor->validateCredentials($usuario, ['password' => $password]);
        } else {
            // Se calcula un hash igual, para no revelar por el tiempo de
            // respuesta qué correos existen.
            Hash::make($password);
            $valido = false;
        }

        if (! $valido || ! $usuario->activo) {
            RateLimiter::hit($llave, 60);
            $this->auditoria->registrar(
                EventoAuditoria::InicioSesionFallido,
                datos: ['email' => $email, 'motivo' => $valido ? 'cuenta_inactiva' : 'credenciales'],
                tiendaId: $usuario instanceof User ? $usuario->tienda_id : null,
                guard: $guard,
            );

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($llave);

        if ($usuario->tieneDosFactoresActivos()) {
            $request->session()->put(self::SESION_PENDIENTE, [
                'guard' => $guard,
                'id' => $usuario->getAuthIdentifier(),
                'expira' => now()->addMinutes(self::MINUTOS_DESAFIO)->getTimestamp(),
            ]);

            return true;
        }

        $this->abrirSesion($guard, $usuario, $request);

        return false;
    }

    /** El usuario que espera el desafío de doble factor en este guard, o null. */
    public function pendiente(string $guard, Request $request): User|AdministradorPlataforma|null
    {
        $pendiente = $request->session()->get(self::SESION_PENDIENTE);

        if (! is_array($pendiente) || ($pendiente['guard'] ?? null) !== $guard) {
            return null;
        }

        if (($pendiente['expira'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::SESION_PENDIENTE);

            return null;
        }

        return Auth::guard($guard)->getProvider()->retrieveById($pendiente['id']);
    }

    /**
     * @throws ValidationException
     */
    public function superarDesafio(string $guard, string $codigo, Request $request): void
    {
        $usuario = $this->pendiente($guard, $request);

        if ($usuario === null || ! $usuario->activo) {
            throw ValidationException::withMessages(['codigo' => 'La verificación caducó. Vuelva a ingresar.']);
        }

        $llave = 'dos-factores:'.$guard.':'.$usuario->getAuthIdentifier();
        $this->asegurarSinBloqueo($llave, $request, 'codigo');

        if (! $this->dosFactores->validarYConsumir($usuario, $codigo)) {
            RateLimiter::hit($llave, 60);
            $this->auditoria->registrar(
                EventoAuditoria::DosFactoresFallido,
                $usuario,
                tiendaId: $usuario instanceof User ? $usuario->tienda_id : null,
                actor: $usuario,
            );

            throw ValidationException::withMessages(['codigo' => 'El código no es válido.']);
        }

        RateLimiter::clear($llave);
        $request->session()->forget(self::SESION_PENDIENTE);
        $this->abrirSesion($guard, $usuario, $request);
    }

    public function cerrarSesion(string $guard, Request $request): void
    {
        $usuario = Auth::guard($guard)->user();

        if ($usuario) {
            $this->auditoria->registrar(EventoAuditoria::CierreSesion, actor: $usuario, guard: $guard);
            $this->sesionesAcceso->cerrarActual($guard, $usuario, $request);
        }

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function abrirSesion(string $guard, User|AdministradorPlataforma $usuario, Request $request): void
    {
        Auth::guard($guard)->login($usuario);
        // Rotación de sesión: el identificador anterior deja de servir.
        $request->session()->regenerate();

        $usuario->forceFill(['ultimo_acceso_at' => now()])->save();
        // Después de regenerar: el registro se ata a la sesión nueva.
        $this->sesionesAcceso->registrar($guard, $usuario, $request);

        $this->auditoria->registrar(EventoAuditoria::InicioSesionExitoso, actor: $usuario, guard: $guard);
    }

    /**
     * @throws ValidationException
     */
    private function asegurarSinBloqueo(string $llave, Request $request, string $campo): void
    {
        if (! RateLimiter::tooManyAttempts($llave, self::INTENTOS_PERMITIDOS)) {
            return;
        }

        event(new Lockout($request));

        throw ValidationException::withMessages([
            $campo => __('auth.throttle', ['seconds' => RateLimiter::availableIn($llave)]),
        ]);
    }

    private function llaveLimite(string $tipo, string $guard, string $email, Request $request): string
    {
        return $tipo.':'.$guard.':'.Str::transliterate(Str::lower($email).'|'.$request->ip());
    }
}
