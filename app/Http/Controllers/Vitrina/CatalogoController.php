<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\ConsultaVitrinaRequest;
use App\Servicios\Vitrina\CatalogoVitrina;
use Illuminate\View\View;

/**
 * Catálogo público de la tienda de la URL. La tienda ya la fijó el middleware
 * tienda.publica; los parámetros de ruta son slugs, nunca ids.
 */
class CatalogoController extends Controller
{
    public function __construct(private readonly CatalogoVitrina $catalogo) {}

    public function portada(): View
    {
        return view('vitrina.portada', $this->catalogo->portada());
    }

    public function categoria(ConsultaVitrinaRequest $request, string $categoria): View
    {
        $encontrada = $this->catalogo->categoria($categoria);
        abort_if($encontrada === null, 404);

        return view('vitrina.categoria', [
            'categoria' => $encontrada,
            'productos' => $this->catalogo->productosDe($encontrada, $request->pagina()),
        ]);
    }

    public function producto(string $producto): View
    {
        $ficha = $this->catalogo->producto($producto);
        abort_if($ficha === null, 404);

        return view('vitrina.producto', $ficha + [
            'selector' => $this->catalogo->selector($ficha['producto']),
        ]);
    }

    public function buscar(ConsultaVitrinaRequest $request): View
    {
        $consulta = $request->consulta();

        return view('vitrina.buscar', [
            'consulta' => $consulta,
            'productos' => $this->catalogo->buscar($consulta, $request->pagina()),
            'terminosValidos' => $this->catalogo->terminos($consulta) !== [],
        ]);
    }

    public function pagina(string $pagina): View
    {
        $encontrada = $this->catalogo->pagina($pagina);
        abort_if($encontrada === null, 404);

        return view('vitrina.pagina', ['pagina' => $encontrada]);
    }
}
