<?php

namespace App\Servicios\Contenido;

use App\Models\Pagina;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Páginas de contenido de la tienda activa. El contenido es Markdown y se
 * guarda tal como lo escribe el comercio: no hay HTML que sanear, porque
 * RenderizadorMarkdown escapa todo HTML al mostrarlo.
 */
class ServicioPaginas
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly AlmacenImagenes $almacen,
    ) {}

    /**
     * @param  array{titulo: string, slug?: ?string, contenido: string, publicada?: bool, orden?: ?int, meta_titulo?: ?string, meta_descripcion?: ?string}  $datos
     *
     * @throws ReglaContenido
     */
    public function crear(array $datos): Pagina
    {
        return $this->conSlugUnico(fn () => DB::transaction(function () use ($datos) {
            // Con la tienda bloqueada, dos altas simultáneas no rebasan el tope.
            Tienda::whereKey($this->contexto->id())->lockForUpdate()->firstOrFail();

            if (Pagina::count() >= Pagina::MAXIMO_POR_TIENDA) {
                throw new ReglaContenido('Su tienda ya tiene '.Pagina::MAXIMO_POR_TIENDA.' páginas. Borre alguna para crear otra.');
            }

            $pagina = new Pagina($this->atributos($datos));
            $pagina->slug = $this->slugDisponible($datos['slug'] ?? null ?: $datos['titulo']);
            if (($datos['modo'] ?? 'texto') === 'secciones') {
                // Nace vacía: el dueño la arma en el editor visual.
                $pagina->contenido = '';
                $pagina->secciones = PaginaInicio::desdeArreglo([], (int) $this->contexto->id())->aJson();
            }
            $pagina->save();

            return $pagina;
        }));
    }

    /**
     * @param  array{titulo: string, slug?: ?string, contenido: string, publicada?: bool, orden?: ?int, meta_titulo?: ?string, meta_descripcion?: ?string}  $datos
     *
     * @throws ReglaContenido
     */
    public function actualizar(Pagina $pagina, array $datos): void
    {
        $atributos = $this->atributos($datos);
        if ($pagina->conSecciones()) {
            unset($atributos['contenido']);
        }
        $pagina->fill($atributos);

        if (! empty($datos['slug']) && Str::slug($datos['slug']) !== $pagina->slug) {
            $pagina->slug = $this->slugDisponible($datos['slug'], $pagina->id);
        }

        $this->conSlugUnico(fn () => $pagina->save());
    }

    /**
     * Guarda las secciones de una página armada con el editor visual. Las
     * imágenes que salieron de la página se borran del almacén al confirmar.
     */
    public function guardarSecciones(Pagina $pagina, array $bloques): PaginaInicio
    {
        $tiendaId = (int) $this->contexto->id();
        $nueva = PaginaInicio::desdeArreglo($bloques, $tiendaId);

        DB::transaction(function () use ($pagina, $nueva, $tiendaId) {
            $bloqueada = Pagina::whereKey($pagina->id)->lockForUpdate()->firstOrFail();
            $anterior = PaginaInicio::desdeJson($bloqueada->secciones, $tiendaId);

            $bloqueada->secciones = $nueva->aJson();
            if (! $bloqueada->isDirty()) {
                return;
            }
            $bloqueada->save();

            foreach (array_diff($anterior?->imagenes() ?? [], $nueva->imagenes()) as $publicId) {
                if (str_starts_with($publicId, 'tiendas/'.$tiendaId.'/bloques/')) {
                    DB::afterCommit(fn () => $this->almacen->eliminar($publicId));
                }
            }
        });

        return $nueva;
    }

    /** Borrado lógico: el slug queda libre para otra página. */
    public function eliminar(Pagina $pagina): void
    {
        $pagina->delete();
    }

    /** @return array<string, mixed> */
    private function atributos(array $datos): array
    {
        return [
            'titulo' => $datos['titulo'],
            'contenido' => trim(str_replace(["\r\n", "\r"], "\n", (string) ($datos['contenido'] ?? ''))),
            'publicada' => (bool) ($datos['publicada'] ?? false),
            'orden' => (int) ($datos['orden'] ?? 0),
            'meta_titulo' => $datos['meta_titulo'] ?? null,
            'meta_descripcion' => $datos['meta_descripcion'] ?? null,
        ];
    }

    private function slugDisponible(string $texto, ?int $ignorarId = null): string
    {
        $base = Str::limit(Str::slug($texto), 120, '') ?: 'pagina';
        $slug = $base;

        for ($intento = 2; Pagina::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists(); $intento++) {
            $slug = $base.'-'.$intento;
        }

        return $slug;
    }

    private function conSlugUnico(callable $operacion): mixed
    {
        try {
            return $operacion();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaContenido('Otra página acaba de tomar esa dirección. Intente de nuevo.');
        }
    }
}
