<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\GuardarCampoProductoRequest;
use App\Models\CampoProducto;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioCamposProducto;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Campos que la tienda pide a sus productos. Permisos por CampoProductoPolicy en las rutas. */
class CampoProductoController extends Controller
{
    public function __construct(
        private readonly ServicioCamposProducto $campos,
        private readonly ContextoTienda $contexto,
    ) {}

    public function index(ServicioLimitesPlan $limites): View
    {
        $tienda = $this->contexto->tienda();
        $this->campos->asegurarBasicos($tienda);
        $campos = $this->campos->campos();

        return view('panel.catalogo.campos.index', [
            'tienda' => $tienda,
            'campos' => $campos,
            'limitePropios' => $limites->planDe($tienda)?->limite_campos_propios,
            'propios' => $campos->where('origen', 'propio')->count(),
        ]);
    }

    public function store(GuardarCampoProductoRequest $request): RedirectResponse
    {
        try {
            $campo = $this->campos->crearPropio($request->validated());
        } catch (LimitePlanExcedido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->withErrors(['nombre' => $e->getMessage()]);
        }

        return redirect()->route('panel.campos.index')->with('exito', "Campo «{$campo->nombre}» agregado. Ya aparece al crear o editar un producto.");
    }

    public function update(GuardarCampoProductoRequest $request, CampoProducto $campo): RedirectResponse
    {
        try {
            $this->campos->actualizar($campo, $request->validated());
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->withErrors(['nombre' => $e->getMessage()]);
        }

        return redirect()->route('panel.campos.index')->with('exito', "Campo «{$campo->nombre}» actualizado.");
    }

    public function destroy(CampoProducto $campo): RedirectResponse
    {
        $this->campos->eliminar($campo);

        return redirect()->route('panel.campos.index')->with('exito', "Campo «{$campo->nombre}» quitado. Ya no se pide en los productos.");
    }
}
