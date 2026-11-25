<?php

namespace App\Servicios\Contenido;

use App\Models\Pagina;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaContenido;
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
    public function __construct(private readonly ContextoTienda $contexto) {}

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
        $pagina->fill($this->atributos($datos));

        if (! empty($datos['slug']) && Str::slug($datos['slug']) !== $pagina->slug) {
            $pagina->slug = $this->slugDisponible($datos['slug'], $pagina->id);
        }

        $this->conSlugUnico(fn () => $pagina->save());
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
            'contenido' => trim(str_replace(["\r\n", "\r"], "\n", (string) $datos['contenido'])),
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
