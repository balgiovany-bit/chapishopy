<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarMenuVitrinaRequest;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Contenido\ServicioMenuVitrina;
use App\Servicios\Vitrina\MenuVitrina;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Menú del encabezado de la vitrina. Solo el dueño, como la apariencia (TiendaPolicy). */
class MenuVitrinaController extends Controller
{
    public function __construct(
        private readonly ServicioMenuVitrina $menus,
        private readonly ContextoTienda $contexto,
    ) {}

    public function edit(): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        return view('panel.menu.edit', [
            'menu' => $this->menus->actual(),
            'destinos' => $this->menus->destinos(),
            'estilos' => MenuVitrina::ESTILOS,
            'maximo' => MenuVitrina::MAXIMO,
            'urlVitrina' => route('vitrina.portada', [PorSegmentoRuta::PARAMETRO => $tienda->slug]),
        ]);
    }

    public function update(GuardarMenuVitrinaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $this->menus->guardar($tienda, $request->validated());

        return redirect()->route('panel.menu.edit')->with('exito', 'Menú guardado. Ya se ve en su tienda.');
    }
}
