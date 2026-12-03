<?php

namespace App\Servicios\Catalogo;

use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alta, edición, publicación y borrado lógico de productos de la tienda activa.
 */
class ServicioProductos
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioLimitesPlan $limites,
        private readonly ServicioOpciones $opciones,
        private readonly ServicioVariantes $variantes,
        private readonly ServicioCamposProducto $campos,
        private readonly ServicioCategorias $categorias,
    ) {}

    /**
     * Sin opciones, el producto recibe su variante única con precio y stock.
     * Con opciones, se crean las opciones y sus valores; las variantes se
     * generan después eligiendo combinaciones.
     *
     * @param  array{nombre: string, slug?: ?string, categoria_id?: ?int, descripcion_corta?: ?string, descripcion?: ?string, tiene_opciones: bool, opciones?: list<array{nombre: string, valores: string|list<string>}>, sku?: ?string, precio?: string, stock?: int}  $datos
     *
     * @throws ReglaCatalogo
     * @throws LimitePlanExcedido
     */
    public function crear(array $datos, ?User $usuario): Producto
    {
        $especificaciones = isset($datos['especificaciones']) ? $this->campos->validarValores($datos['especificaciones']) : null;

        try {
            return DB::transaction(function () use ($datos, $usuario, $especificaciones) {
                $tienda = Tienda::whereKey($this->contexto->id())->lockForUpdate()->with('suscripcionVigente.plan')->firstOrFail();
                $this->limites->verificarProductoAdicional($tienda);

                $producto = Producto::create([
                    'nombre' => $datos['nombre'],
                    'slug' => $this->slugDisponible($datos['slug'] ?? null ?: $datos['nombre']),
                    'categoria_id' => $datos['categoria_id'] ?? null,
                    'marca_id' => $datos['marca_id'] ?? null,
                    'descripcion_corta' => $datos['descripcion_corta'] ?? null,
                    'descripcion' => $datos['descripcion'] ?? null,
                    // Una categoría «solo vitrina» (armas, municiones) no deja elegir.
                    'solo_vitrina' => (bool) ($datos['solo_vitrina'] ?? false) || $this->categorias->exigeSoloVitrina($datos['categoria_id'] ?? null),
                ]);

                if ($datos['tiene_opciones']) {
                    foreach ($datos['opciones'] ?? [] as $opcion) {
                        $valores = is_array($opcion['valores']) ? $opcion['valores'] : ServicioOpciones::separarValores($opcion['valores']);
                        $this->opciones->agregarOpcion($producto, $opcion['nombre'], $valores);
                    }
                } else {
                    $this->variantes->crearUnica($producto, $datos['sku'] ?? null, (string) $datos['precio'], (int) $datos['stock'], $usuario);
                }

                if ($especificaciones !== null) {
                    $this->campos->guardarValores($producto, $especificaciones);
                }

                return $producto;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Otro producto acaba de tomar esa dirección. Intente de nuevo.');
        }
    }

    /**
     * @param  array{nombre: string, slug?: ?string, categoria_id?: ?int, descripcion_corta?: ?string, descripcion?: ?string, destacado?: bool, meta_titulo?: ?string, meta_descripcion?: ?string}  $datos
     */
    public function actualizar(Producto $producto, array $datos): void
    {
        $especificaciones = isset($datos['especificaciones']) ? $this->campos->validarValores($datos['especificaciones']) : null;
        $slugPedido = $datos['slug'] ?? null;
        unset($datos['slug'], $datos['especificaciones']);

        $producto->fill($datos);

        // Ni desmarcándolo ni moviéndolo sale de vitrina mientras su categoría lo exija.
        if ($this->categorias->exigeSoloVitrina($producto->categoria_id)) {
            $producto->solo_vitrina = true;
        }

        if ($slugPedido !== null && Str::slug($slugPedido) !== $producto->slug) {
            $producto->slug = $this->slugDisponible($slugPedido, $producto->id);
        }

        try {
            DB::transaction(function () use ($producto, $especificaciones) {
                $producto->save();
                if ($especificaciones !== null) {
                    $this->campos->guardarValores($producto, $especificaciones);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Esa dirección acaba de ser tomada por otro producto.');
        }
    }

    /**
     * @throws ReglaCatalogo
     */
    public function publicar(Producto $producto, ?User $usuario = null): void
    {
        if (! $producto->variantes()->where('activa', true)->exists()) {
            throw new ReglaCatalogo('Para publicar, el producto necesita al menos una variante activa con precio.');
        }

        $producto->forceFill(['activo' => true])->save();
    }

    public function despublicar(Producto $producto): void
    {
        $producto->forceFill(['activo' => false])->save();
    }

    /** Borrado lógico del producto y de sus variantes. Los pedidos los conservan como texto. */
    public function eliminar(Producto $producto, ?User $usuario = null): void
    {
        DB::transaction(function () use ($producto) {
            $producto->variantes()->orderBy('id')->get()->each->delete();
            $producto->forceFill(['activo' => false])->save();
            $producto->delete();
        });
    }

    /** Slug único entre los productos vivos de la tienda: "camisa", "camisa-2"... */
    public function slugDisponible(string $texto, ?int $ignorarId = null): string
    {
        $base = Str::limit(Str::slug($texto), 160, '') ?: 'producto';
        $slug = $base;

        for ($intento = 2; Producto::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists(); $intento++) {
            $slug = $base.'-'.$intento;
        }

        return $slug;
    }
}
