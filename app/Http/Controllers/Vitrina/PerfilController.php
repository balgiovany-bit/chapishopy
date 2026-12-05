<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\CambiarContrasenaClienteRequest;
use App\Http\Requests\Vitrina\CerrarCuentaClienteRequest;
use App\Http\Requests\Vitrina\DatosClienteRequest;
use App\Http\Requests\Vitrina\DireccionClienteRequest;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioPerfilCliente;
use Illuminate\Http\RedirectResponse;

/**
 * Perfil del comprador con sesión. El cliente sale siempre de la sesión de
 * esta tienda (ServicioCuentaCliente::actual), nunca de la petición.
 */
class PerfilController extends Controller
{
    public function __construct(
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioPerfilCliente $perfil,
    ) {}

    public function datos(DatosClienteRequest $request): RedirectResponse
    {
        $this->perfil->actualizarDatos($this->cuentas->actual(), $request->datos());

        return $this->volver('datos', 'Sus datos quedaron guardados.');
    }

    public function agregarDireccion(DireccionClienteRequest $request): RedirectResponse
    {
        $this->perfil->agregarDireccion($this->cuentas->actual(), $request->validated());

        return $this->volver('direcciones', 'Dirección guardada. La verá lista al comprar.');
    }

    public function actualizarDireccion(DireccionClienteRequest $request, int $direccion): RedirectResponse
    {
        $this->perfil->actualizarDireccion($this->cuentas->actual(), $direccion, $request->validated());

        return $this->volver('direcciones', 'Dirección actualizada.');
    }

    public function eliminarDireccion(int $direccion): RedirectResponse
    {
        $this->perfil->eliminarDireccion($this->cuentas->actual(), $direccion);

        return $this->volver('direcciones', 'Dirección eliminada.');
    }

    public function contrasena(CambiarContrasenaClienteRequest $request): RedirectResponse
    {
        $this->perfil->cambiarContrasena($this->cuentas->actual(), $request->validated('password_actual'), $request->validated('password'), $request);

        return $this->volver('seguridad', 'Contraseña cambiada.');
    }

    public function cerrar(CerrarCuentaClienteRequest $request): RedirectResponse
    {
        $this->perfil->cerrarCuenta($this->cuentas->actual(), $request->validated('confirmacion'));
        $this->cuentas->cerrarSesion($request);

        return redirect()->route('vitrina.portada')->with('exito', 'Su cuenta quedó cerrada y sus datos se borraron. Sus pedidos se conservan en la tienda.');
    }

    private function volver(string $seccion, string $mensaje): RedirectResponse
    {
        return redirect()->to(route('vitrina.cuenta.show').'#'.$seccion)->with('exito', $mensaje);
    }
}
