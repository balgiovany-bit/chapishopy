<?php

namespace App\Servicios\Vitrina;

use App\Models\CarritoItem;
use App\Models\Categoria;
use App\Models\EspecificacionProducto;
use App\Models\Marca;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Excepciones\SinTiendaActiva;
use App\Servicios\Contenido\RenderizadorMarkdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Lecturas del catálogo público de la tienda activa. Todo pasa por los modelos
 * con ámbito y por el alcance visiblesEnVitrina: solo lo publicado, nada
 * borrado. Lo que se repite en cada visita se guarda en CacheVitrina.
 */
class CatalogoVitrina
{
    public const POR_PAGINA = 12;

    private const RELACIONADOS = 4;

    /** Términos más cortos no entran al índice de InnoDB (innodb_ft_min_token_size = 3). */
    private const LARGO_MINIMO_TERMINO = 3;

    private const TERMINOS_MAXIMOS = 6;

    /** Más valores que estos no caben en una lista desplegable útil. */
    private const VALORES_MAXIMOS_FILTRO = 20;

    public function __construct(
        private readonly CacheVitrina $cache,
        private readonly RenderizadorMarkdown $markdown,
    ) {}

    /** Si la tienda tiene al menos un producto visible. */
    public function hayProductos(): bool
    {
        return $this->recordar('hay-productos', fn () => Producto::visiblesEnVitrina()->exists());
    }

    /** Categorías principales visibles con sus subcategorías visibles. */
    public function categorias(): Collection
    {
        return $this->recordar('categorias', fn () => Categoria::query()
            ->whereNull('parent_id')
            ->where('activa', true)
            ->with(['hijas' => fn ($hijas) => $hijas->where('activa', true)->select(['id', 'tienda_id', 'parent_id', 'nombre', 'slug', 'orden'])])
            ->orderBy('orden')->orderBy('nombre')
            ->get(['id', 'tienda_id', 'parent_id', 'nombre', 'slug', 'orden', 'imagen_public_id']));
    }

    /**
     * Foto de cada categoría principal para «Comprar por categoría»: la suya o,
     * si no tiene, la primera foto del primer producto visible con foto de la
     * categoría o de sus subcategorías, en el orden de la página de la
     * categoría. Las que no tienen ninguna quedan fuera.
     *
     * @return array<int, string> categoria_id => public_id
     */
    public function fotosDeCategorias(): array
    {
        return $this->recordar('fotos-categorias', function () {
            $categorias = $this->categorias();
            $ids = $categorias->whereNull('imagen_public_id')
                ->flatMap(fn (Categoria $categoria) => $categoria->hijas->pluck('id')->push($categoria->id))
                ->all();

            // Una sola consulta: el primer producto con foto de cada categoría (límite por grupo).
            $primeros = $ids === [] ? collect() : Categoria::whereIn('id', $ids)
                ->with(['productos' => fn ($productos) => $productos->visiblesEnVitrina()
                    ->whereHas('imagenes')
                    ->select(['id', 'tienda_id', 'categoria_id', 'nombre'])
                    ->orderBy('nombre')->orderBy('id')
                    ->limit(1)
                    ->with(['imagenes' => fn ($imagenes) => $imagenes->select(['id', 'tienda_id', 'producto_id', 'public_id', 'orden'])->limit(1)]),
                ])
                ->get(['id', 'tienda_id'])
                ->map(fn (Categoria $categoria) => $categoria->productos->first())
                ->filter()
                ->keyBy('categoria_id');

            $fotos = [];
            foreach ($categorias as $categoria) {
                if ($categoria->imagen_public_id !== null) {
                    $fotos[$categoria->id] = $categoria->imagen_public_id;

                    continue;
                }

                // Entre la categoría y sus subcategorías, el que va primero por nombre (sin
                // distinguir mayúsculas ni tildes, como la base) y luego por id.
                $producto = $categoria->hijas->pluck('id')->push($categoria->id)
                    ->map(fn (int $id) => $primeros->get($id))
                    ->filter()
                    ->sortBy([
                        fn (Producto $a, Producto $b) => Str::lower(Str::ascii($a->nombre)) <=> Str::lower(Str::ascii($b->nombre)),
                        fn (Producto $a, Producto $b) => $a->id <=> $b->id,
                    ])
                    ->first();

                if ($producto !== null) {
                    $fotos[$categoria->id] = $producto->imagenes->first()->public_id;
                }
            }

            return $fotos;
        });
    }

    public function categoria(string $slug): ?Categoria
    {
        return $this->recordar('categoria:'.$slug, fn () => Categoria::visiblesEnVitrina()
            ->where('slug', $slug)
            ->with([
                'padre:id,tienda_id,nombre,slug',
                'hijas' => fn ($hijas) => $hijas->where('activa', true)->select(['id', 'tienda_id', 'parent_id', 'nombre', 'slug', 'orden']),
            ])
            ->first(['id', 'tienda_id', 'parent_id', 'nombre', 'slug', 'imagen_public_id']));
    }

    /**
     * Productos de la categoría y de sus subcategorías visibles, paginados.
     * $filtros (campo => valor) ya debe venir de filtrosElegidos().
     *
     * @param  array<int, string>  $filtros
     */
    public function productosDe(Categoria $categoria, int $pagina, array $filtros = []): LengthAwarePaginator
    {
        $consulta = $this->tarjetas()->whereIn('categoria_id', $this->idsDe($categoria))->orderBy('nombre')->orderBy('id');
        foreach ($filtros as $campo => $valor) {
            $consulta->whereHas('especificaciones', fn (Builder $especificacion) => $especificacion->where('campo_producto_id', $campo)->where('valor', $valor));
        }

        ksort($filtros);
        $sufijo = $filtros === [] ? '' : ':filtros:'.md5(json_encode($filtros, JSON_THROW_ON_ERROR));

        return $this->paginar('categoria:'.$categoria->id.$sufijo.':pagina:'.$pagina, $consulta, $pagina);
    }

    /**
     * Datos de producto por los que se puede filtrar la categoría, con los
     * valores que de verdad tienen sus productos visibles. Uno que distingue
     * a cada producto (todos los valores distintos, como el número de parte)
     * no agrupa nada y se deja fuera; las listas y el sí o no siempre sirven.
     *
     * @return list<array{id: int, nombre: string, valores: list<array{valor: string, etiqueta: string}>}>
     */
    public function filtrosDe(Categoria $categoria): array
    {
        return $this->recordar('filtros-categoria:'.$categoria->id, function () use ($categoria) {
            $ids = $this->idsDe($categoria);
            $especificaciones = EspecificacionProducto::query()
                ->whereHas('producto', fn (Builder $producto) => $producto->visiblesEnVitrina()->whereIn('categoria_id', $ids))
                ->whereHas('campo')
                ->with('campo:id,tienda_id,nombre,tipo,unidad,orden')
                ->get(['id', 'tienda_id', 'producto_id', 'campo_producto_id', 'valor']);

            $filtros = [];
            foreach ($especificaciones->groupBy('campo_producto_id') as $delCampo) {
                $campo = $delCampo->first()->campo;
                $valores = $delCampo->pluck('valor')->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
                $agrupa = in_array($campo->tipo, ['lista', 'si_no'], true) || $valores->count() < $delCampo->count();

                if ($valores->count() < 2 || $valores->count() > self::VALORES_MAXIMOS_FILTRO || ! $agrupa) {
                    continue;
                }

                $filtros[] = [
                    'id' => $campo->id,
                    'nombre' => $campo->nombre,
                    'orden' => [$campo->orden, $campo->id],
                    'valores' => $valores->map(fn (string $valor) => ['valor' => $valor, 'etiqueta' => $campo->mostrar($valor)])->all(),
                ];
            }

            usort($filtros, fn (array $a, array $b) => $a['orden'] <=> $b['orden']);

            return array_map(fn (array $filtro) => array_diff_key($filtro, ['orden' => true]), $filtros);
        });
    }

    /**
     * Lo que pidió la dirección, quedándose solo con campos y valores de la
     * lista: un valor inventado o de otra tienda no filtra nada.
     *
     * @param  list<array{id: int, nombre: string, valores: list<array{valor: string, etiqueta: string}>}>  $disponibles
     * @param  array<int, string>  $pedidos
     * @return array<int, string>
     */
    public function filtrosElegidos(array $disponibles, array $pedidos): array
    {
        $elegidos = [];
        foreach ($disponibles as $filtro) {
            $valor = $pedidos[$filtro['id']] ?? null;
            if ($valor !== null && in_array($valor, array_column($filtro['valores'], 'valor'), true)) {
                $elegidos[$filtro['id']] = $valor;
            }
        }

        return $elegidos;
    }

    /** @return list<int> la categoría y sus subcategorías visibles */
    private function idsDe(Categoria $categoria): array
    {
        return $categoria->hijas->pluck('id')->push($categoria->id)->all();
    }

    public function marca(string $slug): ?Marca
    {
        return $this->recordar('marca:'.$slug, fn () => Marca::where('slug', $slug)->first(['id', 'tienda_id', 'nombre', 'slug']));
    }

    /** Productos visibles de la marca, paginados. */
    public function productosDeMarca(Marca $marca, int $pagina): LengthAwarePaginator
    {
        return $this->paginar(
            'marca:'.$marca->id.':pagina:'.$pagina,
            $this->tarjetas()->where('marca_id', $marca->id)->orderBy('nombre')->orderBy('id'),
            $pagina,
        );
    }

    /**
     * Ficha completa: fotos, opciones y variantes activas con sus valores.
     *
     * @return array{producto: Producto, relacionados: Collection<int, Producto>}|null
     */
    public function producto(string $slug): ?array
    {
        return $this->recordar('producto:'.$slug, function () use ($slug) {
            $producto = Producto::visiblesEnVitrina()
                ->where('slug', $slug)
                ->with([
                    'categoria:id,tienda_id,parent_id,nombre,slug',
                    'marca:id,tienda_id,nombre,slug',
                    'imagenes:id,tienda_id,producto_id,public_id,orden,texto_alternativo',
                    'opciones.valores',
                    'variantesActivas.valores',
                    // Solo los valores de campos vivos: un campo quitado deja de mostrarse.
                    'especificaciones' => fn ($q) => $q->select(['id', 'tienda_id', 'producto_id', 'campo_producto_id', 'valor'])
                        ->whereHas('campo')
                        ->with('campo:id,tienda_id,nombre,tipo,unidad,orden'),
                ])
                ->first();

            if ($producto === null) {
                return null;
            }

            $relacionados = $producto->categoria_id === null
                ? new Collection
                : $this->tarjetas()->where('categoria_id', $producto->categoria_id)->whereKeyNot($producto->id)
                    ->latest('id')->limit(self::RELACIONADOS)->get();

            return ['producto' => $producto, 'relacionados' => $relacionados];
        });
    }

    /**
     * Datos del selector de variantes para el navegador: precios para
     * mostrar (el servidor recalcula todo al cobrar) y cuántas unidades se
     * pueden comprar, con el tope del carrito.
     *
     * @return array{opciones: list<array{id: int, nombre: string, valores: list<array{id: int, valor: string}>}>, variantes: list<array{id: int, huella: string, valores: list<int>, descripcion: string, precio: string, precio_comparacion: ?string, disponible: bool, disponibles: ?int, quedan: ?int}>}
     */
    public function selector(Producto $producto): array
    {
        return [
            'opciones' => $producto->opciones->map(fn ($opcion) => [
                'id' => $opcion->id,
                'nombre' => $opcion->nombre,
                'valores' => $opcion->valores->map(fn ($valor) => ['id' => $valor->id, 'valor' => $valor->valor])->values()->all(),
            ])->values()->all(),
            'variantes' => $producto->variantesActivas->map(fn (Variante $variante) => [
                'id' => $variante->id,
                'huella' => $variante->huella,
                'valores' => $variante->valores->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(),
                'descripcion' => $variante->descripcion(),
                'precio' => $variante->precio,
                'precio_comparacion' => $variante->precio_comparacion !== null && bccomp($variante->precio_comparacion, $variante->precio, 2) === 1
                    ? $variante->precio_comparacion
                    : null,
                'disponible' => $variante->stock > 0,
                // Cuántas puede comprar (decisión del usuario, 02/12/2026), con el tope del carrito.
                // Lo que solo está en vitrina no publica su stock: se consulta en la tienda.
                'disponibles' => $producto->solo_vitrina ? null : max(0, min((int) $variante->stock, CarritoItem::CANTIDAD_MAXIMA)),
                // Con pocas, además el aviso de últimas unidades.
                'quedan' => ! $producto->solo_vitrina && $variante->stock > 0 && $variante->stock <= (int) config('plataforma.stock_bajo', 3) ? (int) $variante->stock : null,
            ])->values()->all(),
        ];
    }

    /**
     * Búsqueda de texto completo en nombre y descripciones. No se guarda en
     * caché: las llaves no tendrían límite.
     */
    public function buscar(string $consulta, int $pagina): LengthAwarePaginator
    {
        $terminos = $this->terminos($consulta);

        if ($terminos === []) {
            return new LengthAwarePaginator([], 0, self::POR_PAGINA, $pagina, $this->opcionesPaginador());
        }

        // Modo booleano: cada término es obligatorio y admite prefijo ("acaten*").
        $expresion = implode(' ', array_map(fn (string $termino) => '+'.$termino.'*', $terminos));

        return $this->tarjetas()
            ->whereFullText(['nombre', 'descripcion_corta', 'descripcion'], $expresion, ['mode' => 'boolean'])
            ->orderBy('nombre')->orderBy('id')
            ->paginate(self::POR_PAGINA, ['*'], 'pagina', $pagina)
            ->withQueryString();
    }

    /** @return Collection<int, Pagina> */
    public function paginas(): Collection
    {
        return $this->recordar('paginas', fn () => Pagina::publicadas()->get(['id', 'tienda_id', 'titulo', 'slug', 'orden']));
    }

    /**
     * Página publicada con su Markdown ya renderizado. Se renderiza al
     * mostrar (y se guarda en caché), no al guardar: un ajuste del
     * renderizador alcanza a todas las páginas existentes.
     *
     * @return array{pagina: Pagina, html: ?string}|null
     */
    public function pagina(string $slug): ?array
    {
        return $this->recordar('pagina:'.$slug, function () use ($slug) {
            $pagina = Pagina::where('publicada', true)->where('slug', $slug)->first();

            if ($pagina === null) {
                return null;
            }

            // Las de secciones no tienen Markdown: las pinta PreparadorPagina en el controlador.
            return ['pagina' => $pagina, 'html' => $pagina->conSecciones() ? null : $this->markdown->html($pagina->contenido)];
        });
    }

    /**
     * Palabras de la consulta, sin operadores del modo booleano: solo letras y
     * números, cada una de al menos tres caracteres.
     *
     * @return list<string>
     */
    public function terminos(string $consulta): array
    {
        $palabras = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower(mb_substr($consulta, 0, 100))) ?: [];

        return array_values(array_slice(array_unique(array_filter(
            $palabras,
            fn (string $palabra) => mb_strlen($palabra) >= self::LARGO_MINIMO_TERMINO,
        )), 0, self::TERMINOS_MAXIMOS));
    }

    /** Órdenes de la página «todos los productos»: valor => etiqueta. El primero es el de por defecto. */
    public const ORDENES = [
        'recientes' => 'Lo más nuevo',
        'precio_menor' => 'Precio: de menor a mayor',
        'precio_mayor' => 'Precio: de mayor a menor',
        'nombre' => 'Nombre: de la A a la Z',
    ];

    /** Todos los productos visibles, paginados, en el orden pedido y opcionalmente solo ofertas. */
    public function todos(int $pagina, string $orden, bool $soloOfertas): LengthAwarePaginator
    {
        $orden = array_key_exists($orden, self::ORDENES) ? $orden : 'recientes';
        $consulta = $this->tarjetas();

        if ($soloOfertas) {
            $this->soloOfertas($consulta);
        }

        match ($orden) {
            'precio_menor' => $consulta->withMin('variantesActivas as precio_minimo', 'precio')->orderBy('precio_minimo')->orderBy('id'),
            'precio_mayor' => $consulta->withMin('variantesActivas as precio_minimo', 'precio')->orderByDesc('precio_minimo')->orderBy('id'),
            'nombre' => $consulta->orderBy('nombre')->orderBy('id'),
            default => $consulta->latest('id'),
        };

        return $this->paginar('todos:'.$orden.':'.($soloOfertas ? 'ofertas' : 'todo').':pagina:'.$pagina, $consulta, $pagina);
    }

    /**
     * Productos de una sección del editor de la tienda. Los elegidos a mano
     * conservan el orden en que el comercio los puso.
     *
     * @param  list<int>  $elegidos
     * @return Collection<int, Producto>
     */
    public function paraSeccion(string $origen, ?int $categoriaId, array $elegidos, int $limite): Collection
    {
        $limite = max(1, min(12, $limite));
        $clave = 'seccion:'.$origen.':'.($categoriaId ?? 0).':'.implode(',', $elegidos).':'.$limite;

        return $this->recordar($clave, function () use ($origen, $categoriaId, $elegidos, $limite) {
            $consulta = $this->tarjetas();

            switch ($origen) {
                case 'destacados':
                    $consulta->where('destacado', true)->latest('id');
                    break;
                case 'ofertas':
                    $this->soloOfertas($consulta)->latest('id');
                    break;
                case 'categoria':
                    $categoria = $categoriaId === null ? null : $this->categorias()->firstWhere('id', $categoriaId);
                    if ($categoria === null) {
                        return new Collection;
                    }
                    $consulta->whereIn('categoria_id', $categoria->hijas->pluck('id')->push($categoria->id)->all())->latest('id');
                    break;
                case 'elegidos':
                    if ($elegidos === []) {
                        return new Collection;
                    }
                    $posicion = array_flip($elegidos);

                    return $consulta->whereIn('id', $elegidos)->get()
                        ->sortBy(fn (Producto $producto) => $posicion[$producto->id] ?? PHP_INT_MAX)
                        ->values()->take($limite);
                default:
                    $consulta->latest('id');
            }

            return $consulta->limit($limite)->get();
        });
    }

    /** Con al menos una variante activa cuyo precio anterior sea mayor que el actual. */
    private function soloOfertas(Builder $consulta): Builder
    {
        return $consulta->whereHas('variantesActivas', fn (Builder $variantes) => $variantes
            ->whereNotNull('precio_comparacion')
            ->whereColumn('precio_comparacion', '>', 'precio'));
    }

    /**
     * Tarjetas de estos productos en el orden dado; los que ya no están a la
     * venta no aparecen. Sin caché: la lista es de una persona (sus favoritos).
     *
     * @param  list<int>  $ids
     * @return Collection<int, Producto>
     */
    public function tarjetasDe(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $productos = $this->tarjetas()->whereIn('id', $ids)->get()->keyBy('id');

        return new Collection(collect($ids)->map(fn (int $id) => $productos->get($id))->filter()->values()->all());
    }

    /** Consulta base de las tarjetas de producto: solo las columnas que se pintan. */
    private function tarjetas(): Builder
    {
        return Producto::visiblesEnVitrina()
            ->select(['id', 'tienda_id', 'categoria_id', 'nombre', 'slug', 'descripcion_corta', 'destacado', 'solo_vitrina', 'activo', 'created_at'])
            ->with([
                'variantesActivas:id,tienda_id,producto_id,precio,precio_comparacion,stock,activa',
                // Dos fotos: la segunda aparece al pasar el puntero sobre la tarjeta.
                'imagenes' => fn ($imagenes) => $imagenes->select(['id', 'tienda_id', 'producto_id', 'public_id', 'orden', 'texto_alternativo'])->limit(2),
            ]);
    }

    private function paginar(string $clave, Builder $consulta, int $pagina): LengthAwarePaginator
    {
        // Se guarda la página (filas y total), no el paginador: su URL depende de la petición.
        ['filas' => $filas, 'total' => $total] = $this->recordar($clave, fn () => [
            'total' => (clone $consulta)->toBase()->getCountForPagination(),
            'filas' => $consulta->forPage($pagina, self::POR_PAGINA)->get(),
        ]);

        return (new LengthAwarePaginator($filas, $total, self::POR_PAGINA, $pagina, $this->opcionesPaginador()))->withQueryString();
    }

    /** @return array{path: string, pageName: string} */
    private function opcionesPaginador(): array
    {
        return ['path' => request()->url(), 'pageName' => 'pagina'];
    }

    /**
     * La tienda de la llave se lee del contexto vigente en cada llamada, de la
     * misma fuente que usa el ámbito de las consultas (AmbitoTienda). Así la
     * llave y los datos que se guardan bajo ella nunca pueden ser de tiendas
     * distintas, aunque este servicio sobreviva a la petición que lo creó.
     */
    private function recordar(string $clave, \Closure $calcular): mixed
    {
        $tiendaId = app(ContextoTienda::class)->id() ?? throw new SinTiendaActiva('la caché de la vitrina');

        return $this->cache->recordar($tiendaId, $clave, $calcular);
    }
}
