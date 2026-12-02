<?php

namespace App\Servicios\Vitrina;

use App\Enums\EventoAuditoria;
use App\Enums\TipoCorreo;
use App\Models\Cliente;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\AbstractUser as UsuarioSocial;

/**
 * Cuenta del comprador en la tienda activa (guard "cliente").
 *
 * - Una cuenta es de una sola tienda: el proveedor del guard consulta con el
 *   ámbito de la tienda de la URL, así que credenciales y sesión de una tienda
 *   no sirven en otra.
 * - Comprar exige cuenta (02/12/2026). Quien compró como invitado antes de eso
 *   ya es cliente, con contraseña aleatoria. Nadie le pone contraseña desde un
 *   formulario: el registro con un correo que ya existe solo envía a ese
 *   correo el enlace para definirla.
 * - El registro con un correo nuevo entra de una vez. Para volver a entrar
 *   hay que haber probado que el correo es suyo (verificación o enlace de
 *   contraseña). Las respuestas no revelan qué correos existen.
 * - Los enlaces se arman dentro del job del correo: ningún secreto viaja en la
 *   cola. El de contraseña lleva una huella de la contraseña actual, así que
 *   deja de servir en cuanto se usa.
 */
class ServicioCuentaCliente
{
    private const INTENTOS_PERMITIDOS = 5;

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioCarrito $carritos,
    ) {}

    /**
     * El comprador con sesión en esta tienda, o null. Segunda barrera además del
     * ámbito del proveedor: un cliente de otra tienda nunca cuenta aquí.
     */
    public function actual(): ?Cliente
    {
        $cliente = Auth::guard('cliente')->user();

        return $cliente instanceof Cliente && $cliente->tienda_id === (int) $this->contexto->id() ? $cliente : null;
    }

    /**
     * Con un correo nuevo, la cuenta se crea y la persona entra de una vez
     * para poder comprar sin salir de la tienda (decisión del usuario,
     * 02/12/2026); el correo de confirmación sale igual, y para volver a
     * entrar otro día hay que haberlo confirmado. Una cuenta nueva no tiene
     * historial que exponer. Con un correo que ya existe no entra nadie: se
     * manda el enlace a ese correo, y la respuesta no lo revela.
     *
     * @param  array{nombre: string, email: string, password: string, acepta_marketing: bool}  $datos
     * @return bool Si se creó la cuenta y quedó con sesión.
     */
    public function registrar(array $datos, ?string $tokenCarrito, Request $request): bool
    {
        $existente = Cliente::where('email', $datos['email'])->first();

        if ($existente !== null) {
            $this->encolar(TipoCorreo::CuentaReclamar, $existente);

            return false;
        }

        try {
            $cliente = Cliente::create([
                'nombre' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'acepta_marketing' => $datos['acepta_marketing'],
            ]);
        } catch (UniqueConstraintViolationException) {
            // Se registró a la vez desde otra pestaña: se trata como existente.
            $this->encolar(TipoCorreo::CuentaReclamar, Cliente::where('email', $datos['email'])->firstOrFail());

            return false;
        }

        $this->encolar(TipoCorreo::CuentaVerificar, $cliente);
        $this->iniciarSesion($cliente, $tokenCarrito, $request, ['metodo' => 'registro']);

        return true;
    }

    public function verificar(Cliente $cliente, string $huella): bool
    {
        if (! hash_equals(self::huellaCorreo($cliente), $huella)) {
            return false;
        }

        if ($cliente->email_verified_at === null) {
            $cliente->forceFill(['email_verified_at' => now()])->save();
        }

        return true;
    }

    /** @throws ValidationException */
    public function ingresar(string $email, string $password, ?string $tokenCarrito, Request $request): void
    {
        $llave = 'cliente:'.$this->contexto->id().':'.Str::lower($email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($llave, self::INTENTOS_PERMITIDOS)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($llave)])]);
        }

        $cliente = Cliente::where('email', $email)->first();

        if ($cliente === null) {
            // Se calcula un hash igual, para no revelar por el tiempo de respuesta qué correos existen.
            Hash::make($password);
        }

        $valido = $cliente !== null && Hash::check($password, $cliente->password);

        if (! $valido) {
            RateLimiter::hit($llave, 60);
            $this->auditoria->registrar(EventoAuditoria::InicioSesionFallido, datos: ['email' => $email], tiendaId: (int) $this->contexto->id(), guard: 'cliente');

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($cliente->email_verified_at === null) {
            $this->encolar(TipoCorreo::CuentaVerificar, $cliente);

            throw ValidationException::withMessages(['email' => 'Confirme primero su correo: le enviamos de nuevo el enlace.']);
        }

        RateLimiter::clear($llave);
        $this->iniciarSesion($cliente, $tokenCarrito, $request);
    }

    /** Sesión nueva (rotada), el carrito del navegador a su nombre y el registro de auditoría. */
    private function iniciarSesion(Cliente $cliente, ?string $tokenCarrito, Request $request, array $datos = []): void
    {
        Auth::guard('cliente')->login($cliente);
        // Rotación de sesión: el identificador anterior deja de servir.
        $request->session()->regenerate();
        $this->carritos->asociarCliente($tokenCarrito, $cliente);
        $this->auditoria->registrar(EventoAuditoria::InicioSesionExitoso, datos: $datos, actor: $cliente, guard: 'cliente');
    }

    /**
     * Ingreso con Google. Solo con correo verificado por Google: eso prueba
     * que el correo es suyo, así que se vincula a la cuenta que ya tuviera con
     * ese correo en esta tienda (sin tocar sus datos) o se crea una nueva, ya
     * verificada y con una contraseña aleatoria que nadie conoce. Del token de
     * Google no se guarda nada.
     *
     * @throws ValidationException
     */
    public function ingresarConGoogle(UsuarioSocial $usuario, ?string $tokenCarrito, Request $request): void
    {
        $datos = $usuario->getRaw();
        $verificado = ($datos['email_verified'] ?? $datos['verified_email'] ?? false);
        $email = Str::lower(trim((string) $usuario->getEmail()));
        $googleId = (string) $usuario->getId();

        if (! in_array($verificado, [true, 'true'], true) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || $googleId === '' || strlen($googleId) > 64) {
            $this->auditoria->registrar(EventoAuditoria::InicioSesionFallido, datos: ['email' => $email, 'metodo' => 'google'], tiendaId: (int) $this->contexto->id(), guard: 'cliente');

            throw ValidationException::withMessages(['email' => 'Google no confirmó ese correo. Use otra cuenta de Google o regístrese con su correo.']);
        }

        $cliente = Cliente::where('google_id', $googleId)->first() ?? Cliente::where('email', $email)->first();

        if ($cliente !== null && $cliente->google_id !== null && $cliente->google_id !== $googleId) {
            throw ValidationException::withMessages(['email' => 'Ese correo ya está vinculado a otra cuenta de Google. Ingrese con su correo y contraseña.']);
        }

        if ($cliente === null) {
            $cliente = $this->crearDesdeGoogle($usuario, $email, $googleId);
        } elseif ($cliente->google_id === null || $cliente->email_verified_at === null) {
            $cliente->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $cliente->email_verified_at ?? now(),
            ])->save();
        }

        $this->iniciarSesion($cliente, $tokenCarrito, $request, ['metodo' => 'google']);
    }

    private function crearDesdeGoogle(UsuarioSocial $usuario, string $email, string $googleId): Cliente
    {
        $nombre = trim((string) $usuario->getName());
        $cliente = new Cliente([
            'nombre' => mb_substr($nombre !== '' ? $nombre : Str::before($email, '@'), 0, 120),
            'email' => $email,
            // Aleatoria: quien quiera entrar también con contraseña la define con «Olvidé mi contraseña».
            'password' => Str::password(40),
            'acepta_marketing' => false,
        ]);
        $cliente->forceFill(['google_id' => $googleId, 'email_verified_at' => now()]);

        try {
            $cliente->save();
        } catch (UniqueConstraintViolationException) {
            // Entró a la vez desde dos pestañas: la otra ya la creó.
            return Cliente::where('google_id', $googleId)->firstOrFail();
        }

        return $cliente;
    }

    /** Misma respuesta exista o no el correo. */
    public function solicitarRecuperacion(string $email): void
    {
        if ($cliente = Cliente::where('email', $email)->first()) {
            $this->encolar(TipoCorreo::CuentaRecuperar, $cliente);
        }
    }

    public function enlaceVigente(Cliente $cliente, string $huella): bool
    {
        return hash_equals(self::huellaContrasena($cliente), $huella);
    }

    /** Definir la contraseña con el enlace prueba que el correo es suyo. */
    public function restablecer(Cliente $cliente, string $password, Request $request): void
    {
        $cliente->forceFill([
            'password' => $password,
            'email_verified_at' => $cliente->email_verified_at ?? now(),
        ])->save();

        $this->auditoria->registrar(EventoAuditoria::ContrasenaRestablecida, $cliente, actor: $cliente, guard: 'cliente');

        if (Auth::guard('cliente')->check()) {
            $request->session()->regenerate();
        }
    }

    public function cerrarSesion(Request $request): void
    {
        if ($cliente = Auth::guard('cliente')->user()) {
            $this->auditoria->registrar(EventoAuditoria::CierreSesion, actor: $cliente, guard: 'cliente');
        }

        Auth::guard('cliente')->logout();
        // Solo se renueva la sesión: el personal de la tienda que use el mismo navegador sigue en su panel.
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();
    }

    /** Solo si aún no lo confirmó; si ya lo hizo no se manda nada. */
    public function reenviarConfirmacion(Cliente $cliente): void
    {
        if ($cliente->email_verified_at === null) {
            $this->encolar(TipoCorreo::CuentaVerificar, $cliente);
        }
    }

    public function cambiarAvisos(Cliente $cliente, bool $acepta): void
    {
        $cliente->forceFill(['acepta_marketing' => $acepta])->save();
    }

    public static function huellaCorreo(Cliente $cliente): string
    {
        return hash_hmac('sha256', $cliente->id.'|'.Str::lower($cliente->email), (string) config('app.key'));
    }

    public static function huellaContrasena(Cliente $cliente): string
    {
        return substr(hash_hmac('sha256', $cliente->id.'|'.$cliente->password, (string) config('app.key')), 0, 32);
    }

    private function encolar(TipoCorreo $tipo, Cliente $cliente): void
    {
        ServicioCorreos::encolar($tipo, (int) $this->contexto->id(), $cliente->id);
    }
}
