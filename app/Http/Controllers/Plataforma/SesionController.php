<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\MotivoFinImpersonacion;
use App\Http\Controllers\Autenticacion\SesionBaseController;
use App\Servicios\Plataforma\ServicioImpersonacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SesionController extends SesionBaseController
{
    protected function guard(): string
    {
        return 'plataforma';
    }

    protected function area(): string
    {
        return 'plataforma';
    }

    /** Cerrar la sesión de plataforma invalida también la impersonación en curso. */
    public function destroy(Request $request): RedirectResponse
    {
        app(ServicioImpersonacion::class)->finalizarDeSesion($request, MotivoFinImpersonacion::SesionPlataformaCerrada);

        return parent::destroy($request);
    }
}
