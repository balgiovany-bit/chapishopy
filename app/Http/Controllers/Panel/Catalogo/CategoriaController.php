<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\GuardarCategoriaRequest;
use App\Models\Categoria;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function __construct(private readonly ServicioCategorias $categorias) {}

    public function index(): View
    {
        return view('panel.catalogo.categorias.index', [
            'categorias' => Categoria::whereNull('parent_id')
                ->with(['hijas' => fn ($q) => $q->withCount('productos')])
                ->withCount('productos')
                ->orderBy('orden')->orderBy('nombre')
                ->get(),
            'principales' => Categoria::whereNull('parent_id')->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(GuardarCategoriaRequest $request): RedirectResponse
    {
        try {
            $categoria = $this->categorias->crear($request->validated());

            if ($request->hasFile('imagen')) {
                $this->categorias->cambiarImagen($categoria, $request->file('imagen'));
            }
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.categorias.index')->with('exito', "Categoría {$categoria->nombre} creada.");
    }

    public function edit(Categoria $categoria): View
    {
        return view('panel.catalogo.categorias.edit', [
            'categoria' => $categoria,
            'principales' => Categoria::whereNull('parent_id')->whereKeyNot($categoria->id)->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function update(GuardarCategoriaRequest $request, Categoria $categoria): RedirectResponse
    {
        try {
            $this->categorias->actualizar($categoria, $request->validated());

            if ($request->hasFile('imagen')) {
                $this->categorias->cambiarImagen($categoria, $request->file('imagen'));
            } elseif ($request->boolean('quitar_imagen') && $categoria->imagen_public_id !== null) {
                $this->categorias->cambiarImagen($categoria, null);
            }
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.categorias.index')->with('exito', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria): RedirectResponse
    {
        $this->categorias->eliminar($categoria);

        return redirect()->route('panel.categorias.index')->with('exito', 'Categoría eliminada. Sus productos quedaron sin categoría.');
    }
}
