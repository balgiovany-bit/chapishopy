<?php

namespace App\Http\Controllers\Panel;

use App\Enums\MotivoFinImpersonacion;
use App\Http\Controllers\Controller;
use App\Servicios\Plataforma\ServicioImpersonacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Botón "Finalizar soporte" de la barra de impersonación. */
class ImpersonacionController extends Controller
{
    public function __construct(private readonly ServicioImpersonacion $impersonaciones) {}

    public function destroy(Request $request): RedirectResponse
    {
        $cerrada = $this->impersonaciones->finalizarDeSesion($request, MotivoFinImpersonacion::FinalizadaPorAdministrador);

        if ($cerrada === null) {
            return redirect()->route('panel.inicio');
        }

        return redirect()->route('plataforma.tiendas.show', $cerrada->tienda_id)->with('exito', 'Terminó la sesión de soporte.');
    }
}
