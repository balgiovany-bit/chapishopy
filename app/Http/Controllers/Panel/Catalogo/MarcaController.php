<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\GuardarMarcaRequest;
use App\Models\Marca;
use App\Servicios\Catalogo\ServicioMarcas;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Marcas de la tienda activa. Permisos por MarcaPolicy en las rutas. */
class MarcaController extends Controller
{
    public function __construct(private readonly ServicioMarcas $marcas) {}

    public function index(): View
    {
        return view('panel.catalogo.marcas.index', [
            'marcas' => Marca::withCount('productos')->orderBy('nombre')->get(['id', 'tienda_id', 'nombre', 'slug']),
        ]);
    }

    public function store(GuardarMarcaRequest $request): RedirectResponse
    {
        try {
            $marca = $this->marcas->crear($request->validated('nombre'));
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->withErrors(['nombre' => $e->getMessage()]);
        }

        return redirect()->route('panel.marcas.index')->with('exito', "Marca «{$marca->nombre}» creada. Ya puede elegirla en sus productos.");
    }

    public function edit(Marca $marca): View
    {
        return view('panel.catalogo.marcas.edit', ['marca' => $marca]);
    }

    public function update(GuardarMarcaRequest $request, Marca $marca): RedirectResponse
    {
        try {
            $this->marcas->actualizar($marca, $request->validated('nombre'));
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->withErrors(['nombre' => $e->getMessage()]);
        }

        return redirect()->route('panel.marcas.index')->with('exito', 'Marca actualizada.');
    }

    public function destroy(Marca $marca): RedirectResponse
    {
        $this->marcas->eliminar($marca);

        return redirect()->route('panel.marcas.index')->with('exito', "Marca «{$marca->nombre}» eliminada. Sus productos quedaron sin marca.");
    }
}
