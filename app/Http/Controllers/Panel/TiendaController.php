<?php

namespace App\Http\Controllers\Panel;

use App\Enums\FuncionPlan;
use App\Enums\RegimenFiscal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarTiendaRequest;
use App\Http\Requests\Panel\CambiarEnlaceTiendaRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Fiscal\FrasesFel;
use App\Servicios\Fiscal\ServicioDatosFiscales;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Datos generales y fiscales de la tienda activa. Nunca recibe un id de tienda. */
class TiendaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioTiendas $tiendas,
        private readonly ServicioDatosFiscales $datosFiscales,
    ) {}

    public function edit(ServicioLimitesPlan $limites): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        return view('panel.tienda.edit', [
            'tienda' => $tienda,
            'regimenes' => RegimenFiscal::cases(),
            'escenariosIsr' => FrasesFel::ESCENARIOS_ISR,
            'escenarioIsr' => $this->datosFiscales->escenarioIsr(),
            'departamentos' => Departamento::orderBy('codigo')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
            'puedeCambiarEnlace' => in_array(FuncionPlan::EnlacePropio, $limites->funcionesDe($tienda), true),
        ]);
    }

    public function enlace(CambiarEnlaceTiendaRequest $request): RedirectResponse
    {
        try {
            $this->tiendas->cambiarEnlace($this->contexto->tienda(), $request->validated('slug'));
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.tienda.edit')->with('exito', 'Listo: su tienda ya usa el enlace nuevo.');
    }

    public function update(ActualizarTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $datos = $request->safe()->only([
            'nombre', 'descripcion', 'rubro', 'email', 'telefono', 'nit', 'regimen_fiscal', 'codigo_establecimiento', 'direccion', 'departamento_id', 'municipio_id', 'latitud', 'longitud',
        ]);
        // Los datos del emisor del DTE son opcionales en el formulario: si no llegan, se conservan.
        if (($datos['codigo_establecimiento'] ?? null) === null) {
            unset($datos['codigo_establecimiento']);
        }
        $this->tiendas->actualizarDatos($tienda, $datos);

        if ($request->validated('escenario_isr') !== null) {
            $this->datosFiscales->guardarEscenarioIsr((int) $request->validated('escenario_isr'));
        }

        return redirect()->route('panel.tienda.edit')->with('exito', 'Datos de la tienda guardados.');
    }

    public function publicar(): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        try {
            $this->tiendas->publicarDesdePanel($tienda);
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Su tienda está abierta al público.');
    }

    public function ocultar(): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        try {
            $this->tiendas->ocultarDesdePanel($tienda);
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Su vitrina quedó oculta. Puede volver a publicarla cuando quiera.');
    }
}
