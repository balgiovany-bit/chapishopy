<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarMenuVitrinaRequest;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioMenuVitrina;
use Illuminate\Http\RedirectResponse;

/**
 * Menú del encabezado de la vitrina. Solo el dueño, como la apariencia (TiendaPolicy).
 *
 * Desde el 03/12/2026 se edita en la pestaña Menú del editor de la tienda: esta
 * dirección lleva allá, y el guardado por formulario se conserva.
 */
class MenuVitrinaController extends Controller
{
    public function __construct(
        private readonly ServicioMenuVitrina $menus,
        private readonly ContextoTienda $contexto,
    ) {}

    public function edit(): RedirectResponse
    {
        $this->authorize('update', $this->contexto->tienda());

        return redirect()->route('panel.editor.edit', ['pestana' => 'menu']);
    }

    public function update(GuardarMenuVitrinaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $this->menus->guardar($tienda, $request->validated());

        return redirect()->route('panel.editor.edit', ['pestana' => 'menu'])->with('exito', 'Menú guardado. Ya se ve en su tienda.');
    }
}
