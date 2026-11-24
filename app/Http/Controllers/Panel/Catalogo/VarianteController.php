<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarVariantesRequest;
use App\Http\Requests\Catalogo\GenerarVariantesRequest;
use App\Models\Producto;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioVariantes;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Http\RedirectResponse;

/** Variantes de un producto. Las rutas usan scopeBindings. */
class VarianteController extends Controller
{
    public function __construct(private readonly ServicioVariantes $variantes) {}

    public function generar(GenerarVariantesRequest $request, Producto $producto): RedirectResponse
    {
        try {
            $creadas = $this->variantes->generar(
                $producto,
                $request->validated('combinaciones'),
                $request->validated('precio'),
                (int) $request->validated('stock'),
                $request->user(),
            );
        } catch (ReglaCatalogo|LimitePlanExcedido $e) {
            return $this->volver($producto)->withInput()->with('error', $e->getMessage());
        }

        return $this->volver($producto)->with('exito', $creadas->count() === 1 ? 'Se creó 1 variante.' : "Se crearon {$creadas->count()} variantes.");
    }

    public function actualizar(ActualizarVariantesRequest $request, Producto $producto): RedirectResponse
    {
        try {
            $this->variantes->actualizarLote($producto, $request->validated('variantes'), $request->user());
        } catch (ReglaCatalogo $e) {
            return $this->volver($producto)->withInput()->with('error', $e->getMessage());
        }

        return $this->volver($producto)->with('exito', 'Variantes guardadas.');
    }

    public function destroy(Producto $producto, Variante $variante): RedirectResponse
    {
        $this->variantes->eliminar($variante);

        return $this->volver($producto)->with('exito', "Variante {$variante->sku} eliminada.");
    }

    private function volver(Producto $producto): RedirectResponse
    {
        return redirect()->route('panel.productos.edit', $producto);
    }
}
