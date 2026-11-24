<?php

namespace App\Servicios\Catalogo;

use App\Models\Opcion;
use App\Models\Producto;
use App\Models\ValorOpcion;
use App\Models\VarianteValor;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opciones (Talla, Color) y sus valores. Una opción nueva cambia todas las
 * combinaciones, por eso solo se agrega mientras el producto no tiene variantes
 * combinadas. Agregar valores a una opción existente sí se puede siempre.
 */
class ServicioOpciones
{
    private const MAXIMO_VALORES = 30;

    /**
     * @param  list<string>  $valores
     *
     * @throws ReglaCatalogo
     */
    public function agregarOpcion(Producto $producto, string $nombre, array $valores): Opcion
    {
        $nombre = trim($nombre);

        return DB::transaction(function () use ($producto, $nombre, $valores) {
            $bloqueado = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();
            $opciones = $bloqueado->opciones()->get(['id', 'nombre']);

            if ($opciones->count() >= Opcion::MAXIMO_POR_PRODUCTO) {
                throw new ReglaCatalogo('Un producto admite como máximo '.Opcion::MAXIMO_POR_PRODUCTO.' opciones.');
            }

            if ($opciones->contains(fn (Opcion $opcion) => Str::lower($opcion->nombre) === Str::lower($nombre))) {
                throw new ReglaCatalogo("El producto ya tiene la opción {$nombre}.");
            }

            if ($bloqueado->variantes()->where('huella', '!=', '')->exists()) {
                throw new ReglaCatalogo('El producto ya tiene variantes combinadas: una opción nueva cambiaría todas las combinaciones. Elimine las variantes primero.');
            }

            // La variante única de un producto sin opciones deja de tener sentido.
            $unica = $bloqueado->variantes()->where('huella', '')->first();
            if ($unica !== null) {
                if ($unica->stock > 0) {
                    throw new ReglaCatalogo('La variante única tiene stock. Llévelo a cero antes de agregar opciones.');
                }
                $unica->delete();
            }

            $opcion = new Opcion(['nombre' => $nombre, 'orden' => $opciones->count()]);
            $opcion->producto()->associate($bloqueado);
            $opcion->save();

            $this->agregarValores($opcion, $valores);

            return $opcion;
        });
    }

    /**
     * @param  list<string>  $valores
     * @return Collection<int, ValorOpcion> Los valores creados.
     *
     * @throws ReglaCatalogo
     */
    public function agregarValores(Opcion $opcion, array $valores): Collection
    {
        $existentes = $opcion->valores()->pluck('valor')->map(fn ($valor) => Str::lower($valor));
        $nuevos = collect($valores)
            ->map(fn ($valor) => trim((string) $valor))
            ->filter()
            ->unique(fn ($valor) => Str::lower($valor))
            ->reject(fn ($valor) => $existentes->contains(Str::lower($valor)))
            ->values();

        if ($nuevos->isEmpty()) {
            throw new ReglaCatalogo('Escriba al menos un valor nuevo.');
        }

        if ($existentes->count() + $nuevos->count() > self::MAXIMO_VALORES) {
            throw new ReglaCatalogo('Una opción admite como máximo '.self::MAXIMO_VALORES.' valores.');
        }

        return $nuevos->map(function (string $valor, int $indice) use ($opcion, $existentes) {
            $nuevo = new ValorOpcion(['valor' => Str::limit($valor, 60, ''), 'orden' => $existentes->count() + $indice]);
            $nuevo->opcion()->associate($opcion);
            $nuevo->save();

            return $nuevo;
        });
    }

    /**
     * Solo si ninguna variante (ni borrada) usa sus valores: los pedidos
     * antiguos deben poder seguir explicando qué se vendió.
     *
     * @throws ReglaCatalogo
     */
    public function eliminarOpcion(Opcion $opcion): void
    {
        DB::transaction(function () use ($opcion) {
            $ids = $opcion->valores()->pluck('id');

            if (VarianteValor::whereIn('valor_opcion_id', $ids)->exists()) {
                throw new ReglaCatalogo("La opción {$opcion->nombre} está en uso por variantes. Elimine esas variantes primero.");
            }

            ValorOpcion::whereIn('id', $ids)->delete();
            $opcion->delete();
        });
    }

    /** "S, M , G" → ["S", "M", "G"] */
    public static function separarValores(?string $texto): array
    {
        return collect(explode(',', (string) $texto))->map(fn ($valor) => trim($valor))->filter()->values()->all();
    }
}
