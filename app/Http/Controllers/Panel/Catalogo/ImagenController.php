<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\SubirImagenesRequest;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Servicios\Catalogo\ServicioImagenes;
use App\Servicios\Excepciones\LimitePlanExcedido;
use Illuminate\Http\RedirectResponse;
use Throwable;

/** Fotos de un producto. Las rutas usan scopeBindings. */
class ImagenController extends Controller
{
    public function __construct(private readonly ServicioImagenes $imagenes) {}

    public function store(SubirImagenesRequest $request, Producto $producto): RedirectResponse
    {
        try {
            $this->imagenes->subir($producto, $request->file('imagenes'), $request->validated('texto_alternativo'));
        } catch (LimitePlanExcedido $e) {
            return $this->volver($producto)->with('error', $e->getMessage());
        } catch (Throwable $e) {
            // Falla del CDN: se registra y se responde sin detalles internos.
            report($e);

            return $this->volver($producto)->with('error', 'No pudimos subir las imágenes. Intente de nuevo en unos minutos.');
        }

        return $this->volver($producto)->with('exito', 'Imágenes agregadas.');
    }

    public function destroy(Producto $producto, ImagenProducto $imagen): RedirectResponse
    {
        $this->imagenes->eliminar($imagen);

        return $this->volver($producto)->with('exito', 'Imagen eliminada.');
    }

    private function volver(Producto $producto): RedirectResponse
    {
        return redirect()->to(route('panel.productos.edit', $producto).'#imagenes');
    }
}
