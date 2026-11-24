<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\OpcionRequest;
use App\Models\Opcion;
use App\Models\Producto;
use App\Servicios\Catalogo\ServicioOpciones;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Http\RedirectResponse;

/** Opciones y valores de un producto. Las rutas usan scopeBindings. */
class OpcionController extends Controller
{
    public function __construct(private readonly ServicioOpciones $opciones) {}

    public function store(OpcionRequest $request, Producto $producto): RedirectResponse
    {
        try {
            $this->opciones->agregarOpcion($producto, $request->validated('nombre'), ServicioOpciones::separarValores($request->validated('valores')));
        } catch (ReglaCatalogo $e) {
            return $this->volver($producto)->withInput()->with('error', $e->getMessage());
        }

        return $this->volver($producto)->with('exito', 'Opción agregada.');
    }

    public function agregarValores(OpcionRequest $request, Producto $producto, Opcion $opcion): RedirectResponse
    {
        try {
            $nuevos = $this->opciones->agregarValores($opcion, ServicioOpciones::separarValores($request->validated('valores')));
        } catch (ReglaCatalogo $e) {
            return $this->volver($producto)->with('error', $e->getMessage());
        }

        return $this->volver($producto)->with('exito', 'Valores agregados: '.$nuevos->pluck('valor')->implode(', ').'.');
    }

    public function destroy(Producto $producto, Opcion $opcion): RedirectResponse
    {
        try {
            $this->opciones->eliminarOpcion($opcion);
        } catch (ReglaCatalogo $e) {
            return $this->volver($producto)->with('error', $e->getMessage());
        }

        return $this->volver($producto)->with('exito', 'Opción eliminada.');
    }

    private function volver(Producto $producto): RedirectResponse
    {
        return redirect()->to(route('panel.productos.edit', $producto).'#opciones');
    }
}
