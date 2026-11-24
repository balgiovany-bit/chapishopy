<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\CambiarContrasenaRequest;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Seguridad de la propia cuenta: contraseña y acceso al doble factor. */
abstract class PerfilBaseController extends Controller
{
    use Area;

    public function __construct(protected readonly ServicioSeguridadCuenta $seguridad) {}

    public function edit(Request $request): View
    {
        return view('seguridad.perfil', $this->datosArea() + ['usuario' => $request->user($this->guard())]);
    }

    public function actualizarContrasena(CambiarContrasenaRequest $request): RedirectResponse
    {
        $this->seguridad->cambiarContrasena($request->user($this->guard()), $request->validated('password'), $request);

        return redirect($this->ruta('perfil.edit'))->with('exito', 'Contraseña actualizada. Las demás sesiones abiertas se cerraron.');
    }
}
