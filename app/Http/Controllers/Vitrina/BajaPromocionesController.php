<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Baja de promociones desde el enlace firmado de una campaña. No pide
 * iniciar sesión: la firma prueba que el enlace salió de su correo. Abrir el
 * enlace solo pregunta; la baja se confirma con un botón, para que un
 * antivirus que visita los enlaces no dé de baja a nadie.
 */
class BajaPromocionesController extends Controller
{
    public function __construct(private readonly ServicioCuentaCliente $cuentas) {}

    public function show(Request $request, Cliente $cliente): View
    {
        return view('vitrina.promociones-baja', ['accion' => $request->fullUrl(), 'cliente' => $cliente, 'listo' => false]);
    }

    public function store(Cliente $cliente): View
    {
        $this->cuentas->cambiarAvisos($cliente, false);

        return view('vitrina.promociones-baja', ['accion' => null, 'cliente' => $cliente, 'listo' => true]);
    }
}
