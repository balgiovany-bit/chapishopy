<?php

namespace App\Servicios\Catalogo;

use App\Models\Producto;
use App\Models\User;
use App\Models\ValorOpcion;
use App\Models\Variante;
use App\Models\VarianteValor;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Variantes como combinaciones de valores de opción.
 *
 * La "huella" materializa la combinación (ids de valores ordenados y unidos)
 * y, con su índice único por producto, impide dos variantes Roja + Mediana. Se
 * calcula aquí, nunca en el controlador.
 */
class ServicioVariantes
{
    public function __construct(
        private readonly ServicioInventario $inventario,
        private readonly ServicioLimitesPlan $limites,
        private readonly ContextoTienda $contexto,
    ) {}

    /** @param  iterable<int>  $valorIds */
    public static function huellaDe(iterable $valorIds): string
    {
        $ids = collect($valorIds)->map(fn ($id) => (int) $id)->sort()->values();

        return $ids->implode('-');
    }

    /**
     * Combinaciones posibles que aún no existen como variante viva.
     *
     * @return list<array{huella: string, valores: list<ValorOpcion>, descripcion: string}>
     */
    public function combinacionesFaltantes(Producto $producto): array
    {
        $opciones = $producto->opciones()->with('valores')->get();

        if ($opciones->isEmpty() || $opciones->contains(fn ($opcion) => $opcion->valores->isEmpty())) {
            return [];
        }

        $existentes = $producto->variantes()->pluck('huella')->flip();
        $combinaciones = [[]];

        foreach ($opciones as $opcion) {
            $siguientes = [];
            foreach ($combinaciones as $parcial) {
                foreach ($opcion->valores as $valor) {
                    $siguientes[] = [...$parcial, $valor];
                }
            }
            $combinaciones = $siguientes;
        }

        return collect($combinaciones)
            ->map(fn (array $valores) => [
                'huella' => self::huellaDe(array_map(fn (ValorOpcion $valor) => $valor->id, $valores)),
                'valores' => $valores,
                'descripcion' => implode(' / ', array_map(fn (ValorOpcion $valor) => $valor->valor, $valores)),
            ])
            ->reject(fn (array $combinacion) => $existentes->has($combinacion['huella']))
            ->values()
            ->all();
    }

    /**
     * Crea las combinaciones elegidas con un precio y stock iniciales.
     *
     * @param  list<string>  $huellas
     * @return Collection<int, Variante>
     *
     * @throws ReglaCatalogo
     * @throws LimitePlanExcedido
     */
    public function generar(Producto $producto, array $huellas, string $precio, int $stock, ?User $usuario): Collection
    {
        $this->validarPrecio($precio);
        $huellas = array_values(array_unique($huellas));

        return $this->conLlavesUnicas(fn () => DB::transaction(function () use ($producto, $huellas, $precio, $stock, $usuario) {
            $bloqueado = Producto::whereKey($producto->id)->lockForUpdate()->firstOrFail();
            $disponibles = collect($this->combinacionesFaltantes($bloqueado))->keyBy('huella');

            if ($huellas === []) {
                throw new ReglaCatalogo('Elija al menos una combinación.');
            }

            foreach ($huellas as $huella) {
                if (! $disponibles->has($huella)) {
                    throw new ReglaCatalogo('Una de las combinaciones ya existe o no corresponde a este producto. Recargue la página.');
                }
            }

            $this->limites->verificarVariantesAdicionales($this->contexto->tienda()->loadMissing('suscripcionVigente.plan'), $bloqueado, count($huellas));

            return collect($huellas)->map(function (string $huella) use ($bloqueado, $disponibles, $precio, $stock, $usuario) {
                $combinacion = $disponibles[$huella];

                return $this->crear($bloqueado, $combinacion['valores'], $this->skuSugerido($bloqueado, $combinacion['valores']), $precio, null, $stock, $usuario);
            });
        }));
    }

    /**
     * La variante única de un producto sin opciones: huella vacía.
     *
     * @throws ReglaCatalogo
     */
    public function crearUnica(Producto $producto, ?string $sku, string $precio, int $stock, ?User $usuario): Variante
    {
        $this->validarPrecio($precio);

        return $this->conLlavesUnicas(fn () => $this->crear(
            $producto, [], $sku !== null && trim($sku) !== '' ? $sku : $this->skuSugerido($producto, []), $precio, null, $stock, $usuario,
        ));
    }

    /**
     * Edición en lote desde la tabla de variantes. Los ids deben ser variantes
     * vivas de este producto; el stock se ajusta con su movimiento.
     *
     * @param  array<int|string, array{sku: string, precio: string, precio_comparacion: ?string, costo?: ?string, stock: int, peso_gramos: ?int, activa: bool}>  $filas
     *
     * @throws ReglaCatalogo
     */
    public function actualizarLote(Producto $producto, array $filas, ?User $usuario): void
    {
        $this->conLlavesUnicas(fn () => DB::transaction(function () use ($producto, $filas, $usuario) {
            $ids = array_map('intval', array_keys($filas));
            // Bloqueo ordenado por id: dos ediciones simultáneas nunca se cruzan.
            $variantes = $producto->variantes()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($variantes->count() !== count($ids)) {
                throw new ReglaCatalogo('Alguna variante ya no existe o no pertenece a este producto. Recargue la página.');
            }

            foreach ($filas as $id => $fila) {
                $variante = $variantes[(int) $id];
                $this->validarPrecio($fila['precio']);
                $this->validarComparacion($fila['precio'], $fila['precio_comparacion'] ?? null);

                $sku = $this->normalizarSku($fila['sku']);
                if ($sku !== $variante->sku) {
                    $this->exigirSkuLibre($sku, $variante->id);
                }

                $variante->fill([
                    'sku' => $sku,
                    'precio' => $fila['precio'],
                    'precio_comparacion' => $fila['precio_comparacion'] ?? null,
                    'peso_gramos' => $fila['peso_gramos'] ?? null,
                    'activa' => (bool) $fila['activa'],
                ]);
                // Solo si vino: una tabla sin la columna de costo no lo borra.
                if (array_key_exists('costo', $fila)) {
                    $variante->costo = $fila['costo'];
                }
                $variante->save();

                if ((int) $fila['stock'] !== $variante->stock) {
                    $this->inventario->ajustarA($variante, (int) $fila['stock'], $usuario, 'Edición desde el panel');
                }
            }
        }));
    }

    /** Borrado lógico. Si el producto se queda sin variantes activas, deja de estar publicado. */
    public function eliminar(Variante $variante): void
    {
        DB::transaction(function () use ($variante) {
            $producto = Producto::whereKey($variante->producto_id)->lockForUpdate()->firstOrFail();
            $variante->delete();

            if ($producto->activo && ! $producto->variantes()->where('activa', true)->exists()) {
                $producto->forceFill(['activo' => false])->save();
            }
        });
    }

    /**
     * @param  list<ValorOpcion>  $valores
     */
    private function crear(Producto $producto, array $valores, string $sku, string $precio, ?string $comparacion, int $stock, ?User $usuario): Variante
    {
        if ($stock < 0) {
            throw new ReglaCatalogo('El stock inicial no puede ser negativo.');
        }

        $sku = $this->normalizarSku($sku);
        $this->exigirSkuLibre($sku);

        $variante = new Variante([
            'sku' => $sku,
            'precio' => $precio,
            'precio_comparacion' => $comparacion,
            'huella' => self::huellaDe(array_map(fn (ValorOpcion $valor) => $valor->id, $valores)),
            'activa' => true,
        ]);
        $variante->producto()->associate($producto);
        $variante->save();

        foreach ($valores as $valor) {
            VarianteValor::create(['variante_id' => $variante->id, 'valor_opcion_id' => $valor->id]);
        }

        if ($stock > 0) {
            $this->inventario->entrada($variante, $stock, $usuario, 'Stock inicial');
        }

        return $variante;
    }

    /**
     * CAMISA-TIPICA-S-ROJ: slug del producto y abreviatura de cada valor,
     * con sufijo numérico si ya existe en la tienda.
     *
     * @param  list<ValorOpcion>  $valores
     */
    private function skuSugerido(Producto $producto, array $valores): string
    {
        $partes = [Str::upper(Str::limit($producto->slug, 24, ''))];
        foreach ($valores as $valor) {
            $partes[] = Str::upper(Str::limit(Str::slug($valor->valor), 4, ''));
        }

        $base = $this->normalizarSku(implode('-', array_filter($partes)));
        $sku = $base;

        for ($intento = 2; Variante::where('sku', $sku)->exists(); $intento++) {
            $sku = Str::limit($base, 58, '').'-'.$intento;
        }

        return $sku;
    }

    private function normalizarSku(string $sku): string
    {
        $limpio = trim((string) preg_replace('/[^A-Z0-9-]+/', '-', Str::upper(Str::ascii(trim($sku)))), '-');

        if ($limpio === '') {
            throw new ReglaCatalogo('El SKU solo admite letras, números y guiones.');
        }

        return Str::limit($limpio, 64, '');
    }

    private function exigirSkuLibre(string $sku, ?int $ignorarId = null): void
    {
        $ocupado = Variante::where('sku', $sku)->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))->exists();

        if ($ocupado) {
            throw new ReglaCatalogo("El SKU {$sku} ya lo usa otra variante de su tienda.");
        }
    }

    private function validarPrecio(string $precio): void
    {
        if (! preg_match('/^\d{1,10}(\.\d{1,2})?$/', $precio) || bccomp($precio, '0', 2) <= 0) {
            throw new ReglaCatalogo('El precio debe ser un monto mayor que cero, con hasta dos decimales.');
        }
    }

    private function validarComparacion(string $precio, ?string $comparacion): void
    {
        if ($comparacion !== null && $comparacion !== '' && bccomp($comparacion, $precio, 2) <= 0) {
            throw new ReglaCatalogo('El precio anterior (tachado) debe ser mayor que el precio de venta.');
        }
    }

    /**
     * La validación revisa antes; el índice único cubre la carrera entre dos
     * peticiones simultáneas.
     *
     * @template T
     *
     * @param  callable(): T  $operacion
     * @return T
     */
    private function conLlavesUnicas(callable $operacion): mixed
    {
        try {
            return $operacion();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCatalogo('Otra persona acaba de crear la misma variante o SKU. Recargue la página e intente de nuevo.');
        }
    }
}
