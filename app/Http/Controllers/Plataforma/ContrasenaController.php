<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\RestablecerContrasenaRequest;
use App\Http\Requests\Autenticacion\SolicitarEnlaceRequest;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * «¿Olvidó su contraseña?» del equipo de plataforma. La respuesta es la misma
 * exista o no la cuenta. El enlace cambia la contraseña; el doble factor se
 * sigue pidiendo al entrar.
 */
class ContrasenaController extends Controller
{
    public function __construct(private readonly ServicioSeguridadCuenta $seguridad) {}

    public function solicitar(): View
    {
        return view('autenticacion.olvido', ['area' => 'plataforma']);
    }

    public function enviar(SolicitarEnlaceRequest $request): RedirectResponse
    {
        $this->seguridad->enviarEnlacePlataforma($request->validated('email'));

        return back()->with('exito', __('passwords.sent'));
    }

    public function restablecer(Request $request, string $token): View
    {
        return view('autenticacion.restablecer', [
            'area' => 'plataforma',
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function actualizar(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $estado = $this->seguridad->restablecerContrasenaPlataforma($request->safe()->only(['email', 'password', 'token']));

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('passwords.token')]);
        }

        return redirect()->route('plataforma.ingresar')->with('exito', __('passwords.reset').' Ingrese con ella y con el código de su aplicación de autenticación.');
    }
}
