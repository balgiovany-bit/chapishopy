<?php

namespace App\Servicios\Catalogo;

use App\Models\Marca;
use App\Models\Producto;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Marcas de la tienda activa (el ámbito lo pone el trait). El enlace se crea
 * del nombre y es único entre las marcas vigentes de la tienda.
 */
class ServicioMarcas
{
    public function crear(string $nombre): Marca
    {
        return $this->guardar(fn () => Marca::create(['nombre' => $nombre, 'slug' => $this->slugDisponible($nombre)]));
    }

    public function actualizar(Marca $marca, string $nombre): void
    {
        $marca->nombre = $nombre;
        $base = Str::limit(Str::slug($nombre), 80, '') ?: 'marca';

        // Solo cambia el enlace si el nombre nuevo da otro (finca-el-pilar-2 sigue siendo de "Finca El Pilar").
        if ($marca->slug !== $base && preg_match('/^'.preg_quote($base, '/').'-\d+\z/', $marca->slug) !== 1) {
            $marca->slug = $this->slugDisponible($nombre, $marca->id);
        }

        $this->guardar(fn () => $marca->save());
    }

    /** Borrado lógico. Sus productos quedan sin marca. */
    public function eliminar(Marca $marca): void
    {
        DB::transaction(function () use ($marca) {
            Producto::where('marca_id', $marca->id)->update(['marca_id' => null]);
            $marca->delete();
        });
    }

    private function slugDisponible(string $texto, ?int $ignorarId = null): string
    {
        $base = Str::limit(Str::slug($texto), 80, '') ?: 'marca';
        $slug = $base;

        for ($intento = 2; Marca::where('slug', $slug)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists(); $intento++) {
            $slug = $base.'-'.$intento;
        }

        return $slug;
    }

    private function guardar(callable $operacion): mixed
    {
        try {
            return $operacion();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Ese nombre acaba de ser tomado por otra marca. Intente de nuevo.');
        }
    }
}
