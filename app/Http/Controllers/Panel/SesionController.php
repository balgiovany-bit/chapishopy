<?php

namespace App\Http\Controllers\Panel;

use App\Enums\MotivoFinImpersonacion;
use App\Http\Controllers\Autenticacion\SesionBaseController;
use App\Servicios\Plataforma\ServicioImpersonacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SesionController extends SesionBaseController
{
    protected function guard(): string
    {
        return 'web';
    }

    protected function area(): string
    {
        return 'panel';
    }

    /** En una sesión de soporte, "salir" termina la impersonación y conserva la sesión de plataforma. */
    public function destroy(Request $request): RedirectResponse
    {
        $impersonaciones = app(ServicioImpersonacion::class);

        if ($impersonaciones->haySesionDeImpersonacion($request)) {
            $cerrada = $impersonaciones->finalizarDeSesion($request, MotivoFinImpersonacion::FinalizadaPorAdministrador);

            return redirect()->route('plataforma.tiendas.show', $cerrada?->tienda_id ?? 0)->with('exito', 'Terminó la sesión de soporte.');
        }

        return parent::destroy($request);
    }
}
