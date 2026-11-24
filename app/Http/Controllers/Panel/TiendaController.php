<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarTiendaRequest;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Datos generales de la tienda activa. Nunca recibe un id de tienda. */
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

        return view('panel.tienda.edit', ['tienda' => $tienda]);
    }

    public function update(ActualizarTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $this->tiendas->actualizarDatos($tienda, $request->safe()->only(['nombre', 'correo_contacto', 'telefono']));

        return redirect()->route('panel.tienda.edit')->with('exito', 'Datos de la tienda guardados.');
    }
}
