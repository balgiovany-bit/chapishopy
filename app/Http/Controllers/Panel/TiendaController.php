<?php

namespace App\Http\Controllers\Panel;

use App\Enums\RegimenFiscal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarTiendaRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Datos generales y fiscales de la tienda activa. Nunca recibe un id de tienda. */
class TiendaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioTiendas $tiendas,
    ) {}

    public function edit(): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        return view('panel.tienda.edit', [
            'tienda' => $tienda,
            'regimenes' => RegimenFiscal::cases(),
            'departamentos' => Departamento::orderBy('codigo')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
        ]);
    }

    public function update(ActualizarTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $this->tiendas->actualizarDatos($tienda, $request->safe()->only([
            'nombre', 'email', 'telefono', 'nit', 'regimen_fiscal', 'direccion', 'departamento_id', 'municipio_id',
        ]));

        return redirect()->route('panel.tienda.edit')->with('exito', 'Datos de la tienda guardados.');
    }
}
