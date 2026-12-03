<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\ConsultarNitRequest;
use App\Servicios\Fiscal\Nit\ServicioConsultaNit;
use Illuminate\Http\JsonResponse;

/** Comprueba el NIT que escribe el comprador en el checkout y, si se conoce, devuelve el nombre. */
class ConsultaNitController extends Controller
{
    public function __invoke(ConsultarNitRequest $request, ServicioConsultaNit $consultas): JsonResponse
    {
        return response()->json($consultas->consultar($request->validated('nit')));
    }
}
