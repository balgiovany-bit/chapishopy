<?php

namespace App\Http\Controllers\Panel;

use App\Enums\PeriodoEstadisticas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\VerEstadisticasRequest;
use App\Servicios\Panel\ServicioEstadisticas;
use Illuminate\View\View;

class EstadisticasController extends Controller
{
    public function __invoke(VerEstadisticasRequest $request, ServicioEstadisticas $estadisticas): View
    {
        return view('panel.estadisticas', [
            'datos' => $estadisticas->para($request->periodo()),
            'periodos' => PeriodoEstadisticas::cases(),
        ]);
    }
}
