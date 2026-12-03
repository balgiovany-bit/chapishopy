<?php

namespace App\Servicios\Catalogo;

use App\Models\Categoria;
use App\Models\Producto;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** Categorías con un solo nivel de subcategoría. */
class ServicioCategorias
{
    public function __construct(private readonly AlmacenImagenes $almacen) {}

    /**
     * Imagen de la categoría para la vitrina: misma validación y mismo almacén
     * que las fotos de producto. Sin archivo, se quita. La anterior se borra
     * del almacén al confirmar.
     */
    public function cambiarImagen(Categoria $categoria, ?UploadedFile $archivo): void
    {
        $nueva = $archivo === null ? null : $this->almacen->subir($archivo, 'tiendas/'.$categoria->tienda_id.'/categorias');
        $anterior = $categoria->imagen_public_id;

        try {
            DB::transaction(function () use ($categoria, $nueva, $anterior) {
                $categoria->forceFill(['imagen_public_id' => $nueva])->save();

                if ($anterior !== null) {
                    DB::afterCommit(fn () => $this->almacen->eliminar($anterior));
                }
            });
        } catch (Throwable $error) {
            if ($nueva !== null) {
                $this->almacen->eliminar($nueva);
            }

            throw $error;
        }
    }

    /**
     * @param  array{nombre: string, slug?: ?string, parent_id?: ?int, orden?: int, activa?: bool}  $datos
     */
    public function crear(array $datos): Categoria
    {
        $this->validarPadre($datos['parent_id'] ?? null, null);

        return $this->guardar(fn () => Categoria::create([
            'nombre' => $datos['nombre'],
            'slug' => $this->slugDisponible($datos['slug'] ?? null ?: $datos['nombre']),
            'parent_id' => $datos['parent_id'] ?? null,
            'orden' => $datos['orden'] ?? 0,
            'activa' => $datos['activa'] ?? true,
            'solo_vitrina' => $datos['solo_vitrina'] ?? false,
        ]));
    }

    /**
     * @param  array{nombre: string, slug?: ?string, parent_id?: ?int, orden?: int, activa?: bool}  $datos
     */
    public function actualizar(Categoria $categoria, array $datos): void
    {
        $this->validarPadre($datos['parent_id'] ?? null, $categoria);

        $categoria->fill([
            'nombre' => $datos['nombre'],
            'parent_id' => $datos['parent_id'] ?? null,
            'orden' => $datos['orden'] ?? 0,
            'activa' => $datos['activa'] ?? true,
        ]);

        // Sin el dato (otra pantalla que edita la categoría), la marca se conserva.
        if (array_key_exists('solo_vitrina', $datos)) {
            $categoria->solo_vitrina = (bool) $datos['solo_vitrina'];
        }

        if (! empty($datos['slug']) && Str::slug($datos['slug']) !== $categoria->slug) {
            $categoria->slug = $this->slugDisponible($datos['slug'], $categoria->id);
        }

        $this->guardar(fn () => DB::transaction(function () use ($categoria) {
            $categoria->save();
            $this->aplicarSoloVitrina($categoria);
        }));
    }

    /**
     * Si la categoría (o su superior) está marcada, todo lo que tiene ella y
     * sus subcategorías queda solo en vitrina. Desmarcarla no libera nada:
     * volver a vender en línea se decide producto por producto. Guardar la
     * categoría ya invalidó la caché de la vitrina.
     */
    private function aplicarSoloVitrina(Categoria $categoria): void
    {
        $categoria->load('padre:id,tienda_id,solo_vitrina');
        if (! $categoria->exigeSoloVitrina()) {
            return;
        }

        $ids = Categoria::where('parent_id', $categoria->id)->pluck('id')->push($categoria->id);
        Producto::whereIn('categoria_id', $ids)->where('solo_vitrina', false)->update(['solo_vitrina' => true]);
    }

    /** Si un producto en esta categoría debe quedar solo en vitrina. */
    public function exigeSoloVitrina(?int $categoriaId): bool
    {
        return $categoriaId !== null && Categoria::whereKey($categoriaId)->exigenSoloVitrina()->exists();
    }

    /** Borrado lógico. Sus subcategorías suben de nivel y sus productos quedan sin categoría. */
    public function eliminar(Categoria $categoria): void
    {
        DB::transaction(function () use ($categoria) {
            Categoria::where('parent_id', $categoria->id)->update(['parent_id' => null]);
            Producto::where('categoria_id', $categoria->id)->update(['categoria_id' => null]);
            $categoria->delete();
        });
    }

    /**
     * Deshacer una categoría elegida por error en el recorrido de inicio. Solo
     * si está vacía: con productos o subcategorías, quitarla los dejaría sin
     * categoría, y eso se decide en la pantalla de Categorías.
     *
     * @throws ReglaCatalogo
     */
    public function quitarVacia(Categoria $categoria): void
    {
        if (Producto::where('categoria_id', $categoria->id)->exists() || Categoria::where('parent_id', $categoria->id)->exists()) {
            throw new ReglaCatalogo("«{$categoria->nombre}» ya tiene productos o subcategorías: para quitarla, cámbielos antes desde Categorías.");
        }

        $this->eliminar($categoria);
    }

    private function validarPadre(?int $padreId, ?Categoria $categoria): void
    {
        if ($padreId === null) {
            return;
        }

        if ($categoria !== null && $padreId === $categoria->id) {
            throw new ReglaCatalogo('Una categoría no puede ser su propia subcategoría.');
        }

        $padre = Categoria::find($padreId);

        if ($padre === null) {
            throw new ReglaCatalogo('La categoría superior no existe.');
        }

        if ($padre->parent_id !== null) {
            throw new ReglaCatalogo('Solo se permite un nivel de subcategoría.');
        }

        if ($categoria !== null && Categoria::where('parent_id', $categoria->id)->exists()) {
            throw new ReglaCatalogo('Esta categoría tiene subcategorías: no puede convertirse en subcategoría.');
        }
    }

    private function slugDisponible(string $texto, ?int $ignorarId = null): string
    {
        $base = Str::limit(Str::slug($texto), 80, '') ?: 'categoria';
        $slug = $base;

        for ($intento = 2; Categoria::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists(); $intento++) {
            $slug = $base.'-'.$intento;
        }

        return $slug;
    }

    private function guardar(callable $operacion): mixed
    {
        try {
            return $operacion();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Esa dirección acaba de ser tomada por otra categoría.');
        }
    }
}
