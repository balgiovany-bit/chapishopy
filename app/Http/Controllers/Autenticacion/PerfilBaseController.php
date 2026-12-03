<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\CambiarContrasenaRequest;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use App\Servicios\Autenticacion\ServicioSesionesAcceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Seguridad de la propia cuenta: contraseña, doble factor y sesiones abiertas. */
abstract class PerfilBaseController extends Controller
{
    use Area;

    public function __construct(
        protected readonly ServicioSeguridadCuenta $seguridad,
        protected readonly ServicioSesionesAcceso $sesiones,
    ) {}

    public function edit(Request $request): View
    {
        $usuario = $request->user($this->guard());

        return view('seguridad.perfil', $this->datosArea() + [
            'usuario' => $usuario,
            'sesionesAcceso' => $this->sesiones->recientes($usuario),
            'sesionActual' => $request->session()->get(ServicioSesionesAcceso::llave($this->guard())),
        ]);
    }

    public function actualizarContrasena(CambiarContrasenaRequest $request): RedirectResponse
    {
        $this->seguridad->cambiarContrasena($request->user($this->guard()), $request->validated('password'), $request);

        return redirect($this->ruta('perfil.edit'))->with('exito', 'Contraseña actualizada. Las demás sesiones abiertas se cerraron.');
    }

    public function cerrarSesion(Request $request, int $sesion): RedirectResponse
    {
        $cerrada = $this->sesiones->cerrar($this->guard(), $request->user($this->guard()), $sesion, $request);

        return redirect($this->ruta('perfil.edit').'#sesiones')
            ->with($cerrada ? 'exito' : 'info', $cerrada ? 'Se cerró esa sesión: en ese dispositivo tendrán que ingresar de nuevo.' : 'Esa sesión ya estaba cerrada.');
    }

    public function cerrarOtrasSesiones(Request $request): RedirectResponse
    {
        $cuantas = $this->sesiones->cerrarLasDemas($this->guard(), $request->user($this->guard()), $request);

        return redirect($this->ruta('perfil.edit').'#sesiones')
            ->with('exito', $cuantas === 1 ? 'Se cerró 1 sesión en otro dispositivo.' : "Se cerraron {$cuantas} sesiones en otros dispositivos.");
    }
}
