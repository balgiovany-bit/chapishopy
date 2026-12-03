<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\MesFinanzasRequest;
use App\Http\Requests\Plataforma\SimularOfertaRequest;
use App\Models\Plan;
use App\Servicios\Excepciones\ReglaOferta;
use App\Servicios\Plataforma\Finanzas\ReporteFinanzas;
use App\Servicios\Plataforma\Finanzas\ServicioFinanzas;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Balance, proyección, diagnóstico de ofertas y reporte mensual. Solo el superadministrador (Gate plataforma.finanzas). */
class FinanzasController extends Controller
{
    public function __construct(private readonly ServicioFinanzas $finanzas) {}

    public function index(MesFinanzasRequest $request): View
    {
        $mes = $request->mes();

        return view('plataforma.finanzas.index', [
            'mes' => $mes,
            'resumen' => $this->finanzas->resumenMes($mes),
            'serie' => $this->finanzas->serie(6),
            'proyeccion' => $this->finanzas->proyeccion(),
            'comisiones' => $this->finanzas->comisionesDelMes($mes),
        ]);
    }

    public function simulador(SimularOfertaRequest $request): View
    {
        $datos = $request->validated();
        $planes = Plan::where('precio_mensual', '>', 0)->orderBy('orden')->orderBy('id')->get(['id', 'nombre', 'precio_mensual', 'orden']);
        $resultado = null;
        $error = null;

        if (isset($datos['plan_id'])) {
            try {
                $resultado = $this->finanzas->simular(Plan::findOrFail($datos['plan_id']), $datos);
            } catch (ReglaOferta $e) {
                $error = $e->getMessage();
            }
        }

        return view('plataforma.finanzas.simulador', ['planes' => $planes, 'resultado' => $resultado, 'error' => $error, 'datos' => $datos]);
    }

    public function reporte(MesFinanzasRequest $request, ReporteFinanzas $reporte): Response
    {
        $mes = $request->mes();

        return response($reporte->pdf($mes), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$reporte->nombreArchivo($mes).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
