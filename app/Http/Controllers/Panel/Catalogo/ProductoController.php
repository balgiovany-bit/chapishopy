<?php

namespace App\Http\Controllers\Panel\Catalogo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\ActualizarProductoRequest;
use App\Http\Requests\Catalogo\CrearProductoRequest;
use App\Http\Requests\Catalogo\FiltrarProductosRequest;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioCamposProducto;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function __construct(
        private readonly ServicioProductos $productos,
        private readonly ServicioVariantes $variantes,
        private readonly ServicioLimitesPlan $limites,
        private readonly ContextoTienda $contexto,
        private readonly ServicioCamposProducto $campos,
    ) {}

    public function index(FiltrarProductosRequest $request): View
    {
        $filtros = $request->validated();

        return view('panel.catalogo.productos.index', [
            'productos' => Producto::query()
                ->select(['id', 'tienda_id', 'categoria_id', 'nombre', 'slug', 'activo', 'destacado', 'updated_at'])
                ->with(['categoria:id,nombre', 'imagenes' => fn ($q) => $q->select(['id', 'producto_id', 'tienda_id', 'public_id', 'orden'])])
                ->withCount('variantes')
                ->withSum('variantes as stock_total', 'stock')
                ->withMin('variantes as precio_minimo', 'precio')
                ->withMax('variantes as precio_maximo', 'precio')
                ->when($filtros['buscar'] ?? null, fn ($q, $texto) => $q->where('nombre', 'like', '%'.$texto.'%'))
                // Una categoría principal incluye sus subcategorías: ahí viven casi todos los productos.
                ->when($filtros['categoria'] ?? null, fn ($q, $id) => $q->whereIn('categoria_id', Categoria::where(fn ($c) => $c->whereKey($id)->orWhere('parent_id', $id))->pluck('id')))
                ->when(($filtros['estado'] ?? null) === 'publicado', fn ($q) => $q->where('activo', true))
                ->when(($filtros['estado'] ?? null) === 'borrador', fn ($q) => $q->where('activo', false))
                ->latest('id')
                ->paginate(20)
                ->withQueryString(),
            // Cada principal con sus subcategorías debajo, como en la pantalla de Categorías.
            'categorias' => Categoria::whereNull('parent_id')->with('hijas:id,tienda_id,parent_id,nombre,orden')
                ->orderBy('orden')->orderBy('nombre')->get(['id', 'tienda_id', 'nombre', 'orden']),
            'filtros' => $filtros,
            'hayFiltros' => array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '') !== [],
            'plan' => $this->limites->planDe($this->contexto->tienda()),
            'totalProductos' => Producto::count(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        if (! Categoria::exists()) {
            return redirect()->route('panel.categorias.index')
                ->with('aviso', 'Antes de crear productos, cree al menos una categoría (por ejemplo «Bebidas» o «Blusas»). Cada producto va dentro de una.');
        }

        $this->campos->asegurarBasicos($this->contexto->tienda());

        return view('panel.catalogo.productos.create', [
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre', 'parent_id']),
            'marcas' => Marca::orderBy('nombre')->get(['id', 'nombre']),
            'campos' => $this->campos->campos(),
        ]);
    }

    public function store(CrearProductoRequest $request): RedirectResponse
    {
        try {
            $producto = $this->productos->crear($request->validated(), $request->user());
        } catch (ReglaCatalogo|LimitePlanExcedido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $mensaje = $request->boolean('tiene_opciones')
            ? 'Producto creado. Ahora elija qué combinaciones vende.'
            : 'Producto creado. Agregue fotos y publíquelo cuando esté listo.';

        return redirect()->route('panel.productos.edit', $producto)->with('exito', $mensaje);
    }

    public function edit(Producto $producto, ServicioApariencia $apariencia): View
    {
        $this->campos->asegurarBasicos($this->contexto->tienda());
        $producto->load([
            'categoria:id,tienda_id,nombre,parent_id,solo_vitrina',
            'categoria.padre:id,tienda_id,solo_vitrina',
            'imagenes',
            'opciones.valores',
            'variantes' => fn ($q) => $q->with('valores')->orderBy('huella'),
        ]);

        return view('panel.catalogo.productos.edit', [
            'producto' => $producto,
            // Armas, municiones: la categoría manda y la casilla no se puede desmarcar.
            'vitrinaPorCategoria' => $producto->categoria?->exigeSoloVitrina() ?? false,
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre', 'parent_id']),
            'marcas' => Marca::orderBy('nombre')->get(['id', 'nombre']),
            'combinaciones' => $this->variantes->combinacionesFaltantes($producto),
            'campos' => $this->campos->campos(),
            'especificaciones' => $producto->especificaciones()->pluck('valor', 'campo_producto_id')->all(),
            'plan' => $this->limites->planDe($this->contexto->tienda()),
            // El editor de fotos propone el recorte que usa la vitrina.
            'formaFoto' => $apariencia->personalizacion()->fotoEfectiva($apariencia->actual()->plantilla),
        ]);
    }

    public function update(ActualizarProductoRequest $request, Producto $producto): RedirectResponse
    {
        try {
            $this->productos->actualizar($producto, $request->validated());
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.productos.edit', $producto)->with('exito', 'Datos del producto guardados.');
    }

    public function publicar(Request $request, Producto $producto): RedirectResponse
    {
        try {
            $this->productos->publicar($producto, $request->user());
        } catch (ReglaCatalogo $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Producto publicado.');
    }

    public function despublicar(Producto $producto): RedirectResponse
    {
        $this->productos->despublicar($producto);

        return back()->with('exito', 'El producto ya no se muestra en la vitrina.');
    }

    public function destroy(Request $request, Producto $producto): RedirectResponse
    {
        $this->productos->eliminar($producto, $request->user());

        return redirect()->route('panel.productos.index')->with('exito', "Producto {$producto->nombre} eliminado.");
    }
}
