<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

/**
 * Ingreso del comprador con Google.
 *
 * Google solo acepta direcciones de retorno registradas, así que hay una sola
 * para toda la plataforma (/cuenta/google/retorno). La tienda de origen queda
 * en la sesión; el retorno solo reenvía a esa tienda, donde el middleware de
 * siempre fija el ámbito, y ahí se completa el ingreso. Socialite verifica el
 * parámetro "state" contra la sesión, así que un enlace armado por otro no sirve.
 */
class IngresoGoogleController extends Controller
{
    private const LLAVE_TIENDA = 'google_tienda';

    private const ERROR = 'No pudimos completar el ingreso con Google. Intente de nuevo o use su correo y contraseña.';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioCarrito $carritos,
    ) {}

    public static function configurado(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirigir(Request $request): RedirectResponse
    {
        abort_unless(self::configurado(), 404);

        $request->session()->put(self::LLAVE_TIENDA, (int) $this->contexto->id());

        return Socialite::driver('google')->redirect();
    }

    /** Fuera de la vitrina: no hay tienda en la URL. Solo reenvía, con lo mínimo. */
    public function retorno(Request $request): RedirectResponse
    {
        $tiendaId = $request->session()->get(self::LLAVE_TIENDA);
        $tienda = is_int($tiendaId) ? Tienda::find($tiendaId) : null;

        if ($tienda === null || ! $tienda->esPublica()) {
            return redirect()->route('inicio');
        }

        $parametros = ['tienda' => $tienda->slug];
        foreach (['code', 'state', 'error'] as $clave) {
            if (is_string($request->query($clave))) {
                $parametros[$clave] = $request->query($clave);
            }
        }

        return redirect()->route('vitrina.cuenta.google.completar', $parametros);
    }

    public function completar(Request $request): RedirectResponse
    {
        abort_unless(self::configurado(), 404);

        $ingreso = redirect()->route('vitrina.cuenta.ingresar');
        $origen = $request->session()->pull(self::LLAVE_TIENDA);

        // Se completa solo en la tienda donde empezó.
        if ($origen !== (int) $this->contexto->id()) {
            return $ingreso->with('error', self::ERROR);
        }

        if ($request->query('error') !== null || ! is_string($request->query('code'))) {
            return $ingreso->with('error', 'Se canceló el ingreso con Google.');
        }

        try {
            $usuario = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $ingreso->with('error', self::ERROR);
        } catch (Throwable $error) {
            report($error);

            return $ingreso->with('error', self::ERROR);
        }

        try {
            $token = $request->cookie($this->carritos->nombreCookie());
            $this->cuentas->ingresarConGoogle($usuario, is_string($token) ? $token : null, $request);
        } catch (ValidationException $error) {
            return $ingreso->with('error', collect($error->errors())->flatten()->first() ?? self::ERROR);
        }

        return redirect()->intended(route('vitrina.cuenta.show'));
    }
}
