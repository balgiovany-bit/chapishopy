<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\RestablecerContrasenaRequest;
use App\Http\Requests\Autenticacion\SolicitarEnlaceRequest;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * "¿Olvidó su contraseña?" del panel. La respuesta es la misma exista o no el
 * correo, para no revelar qué cuentas hay.
 */
class ContrasenaController extends Controller
{
    public function __construct(private readonly ServicioSeguridadCuenta $seguridad) {}

    public function solicitar(): View
    {
        return view('autenticacion.olvido');
    }

    public function enviar(SolicitarEnlaceRequest $request): RedirectResponse
    {
        Password::broker('users')->sendResetLink($request->safe()->only('email'));

        return back()->with('exito', __('passwords.sent'));
    }

    public function restablecer(Request $request, string $token): View
    {
        return view('autenticacion.restablecer', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function actualizar(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $estado = $this->seguridad->restablecerContrasena($request->safe()->only(['email', 'password', 'token']));

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('passwords.token')]);
        }

        return redirect()->route('panel.ingresar')->with('exito', __('passwords.reset').' Ya puede ingresar.');
    }
}
