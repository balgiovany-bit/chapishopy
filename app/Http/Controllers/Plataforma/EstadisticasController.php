<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\PeriodoEstadisticas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\VerEstadisticasPlataformaRequest;
use App\Servicios\Plataforma\ServicioEstadisticasPlataforma;
use Illuminate\View\View;

class EstadisticasController extends Controller
{
    public function __invoke(VerEstadisticasPlataformaRequest $request, ServicioEstadisticasPlataforma $estadisticas): View
    {
        return view('plataforma.estadisticas', [
            'datos' => $estadisticas->para($request->periodo(), $request->conEjemplo()),
            'periodos' => PeriodoEstadisticas::cases(),
            'conEjemplo' => $request->conEjemplo(),
        ]);
    }
}
