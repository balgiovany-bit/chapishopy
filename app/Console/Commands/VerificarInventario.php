<?php

namespace App\Console\Commands;

use App\Enums\TipoMovimientoInventario;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use Illuminate\Console\Command;

/**
 * Comprueba que el inventario está íntegro, tienda por tienda dentro de su
 * ámbito. Es la verificación que cierra la prueba de carga:
 *
 * 1. El stock de cada variante es la suma de su libro de movimientos.
 * 2. Cada pedido tiene exactamente su venta: el neto de sus movimientos de
 *    venta y liberación es menos lo vendido, o cero si se liberó.
 *
 * Termina con error si encuentra una diferencia.
 */
class VerificarInventario extends Command
{
    protected $signature = 'inventario:verificar {--tienda= : Slug de una tienda para imprimir, por producto, lo que entró, lo vendido y el stock final}';

    protected $description = 'Comprueba que el stock coincide con el libro de movimientos y con los pedidos';

    public function handle(ContextoTienda $contexto): int
    {
        $diferencias = [];
        $variantes = 0;
        $pedidos = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, &$diferencias, &$variantes, &$pedidos) {
            $contexto->ejecutarEn($tienda, function () use ($tienda, &$diferencias, &$variantes, &$pedidos) {
                Variante::withTrashed()->orderBy('id')->each(function (Variante $variante) use ($tienda, &$diferencias, &$variantes) {
                    $variantes++;
                    $libro = (int) MovimientoInventario::where('variante_id', $variante->id)->sum('cantidad');

                    if ($libro !== $variante->stock) {
                        $diferencias[] = "{$tienda->slug}: la variante {$variante->id} tiene stock {$variante->stock} y no coincide con su libro de movimientos ({$libro}).";
                    }
                });

                Pedido::orderBy('id')->each(function (Pedido $pedido) use ($tienda, &$diferencias, &$pedidos) {
                    $pedidos++;
                    $vendido = (int) PedidoItem::where('pedido_id', $pedido->id)->sum('cantidad');
                    $neto = (int) MovimientoInventario::where('referencia_tipo', Pedido::class)->where('referencia_id', $pedido->id)
                        ->whereIn('tipo', [TipoMovimientoInventario::Venta, TipoMovimientoInventario::Liberacion])->sum('cantidad');
                    $esperado = $pedido->stock_liberado_at === null ? -$vendido : 0;

                    if ($neto !== $esperado) {
                        $diferencias[] = "{$tienda->slug}: el pedido #{$pedido->numero} movió {$neto} unidades y debía mover {$esperado}.";
                    }
                });
            });
        });

        if ($slug = $this->option('tienda')) {
            $this->resumen($contexto, (string) $slug);
        }

        foreach ($diferencias as $diferencia) {
            $this->error($diferencia);
        }

        if ($diferencias !== []) {
            return self::FAILURE;
        }

        $this->info("Inventario íntegro: {$variantes} variantes y {$pedidos} pedidos revisados.");

        return self::SUCCESS;
    }

    /**
     * Por producto de una tienda: entradas, vendido neto, devuelto y stock final, todo
     * desde el libro de movimientos. Es el resultado que se reporta de la prueba de carga.
     */
    private function resumen(ContextoTienda $contexto, string $slug): void
    {
        $tienda = Tienda::where('slug', $slug)->first();

        if ($tienda === null) {
            $this->warn("No existe la tienda {$slug}.");

            return;
        }

        $contexto->ejecutarEn($tienda, function () use ($tienda) {
            $suma = fn (Variante $variante, array $tipos) => (int) MovimientoInventario::where('variante_id', $variante->id)->whereIn('tipo', $tipos)->sum('cantidad');

            $filas = Variante::withTrashed()->with('producto')->orderBy('id')->get()->map(fn (Variante $variante) => [
                $variante->producto?->nombre,
                $suma($variante, [TipoMovimientoInventario::Entrada, TipoMovimientoInventario::Ajuste]),
                -$suma($variante, [TipoMovimientoInventario::Venta, TipoMovimientoInventario::Liberacion]),
                $suma($variante, [TipoMovimientoInventario::Devolucion]),
                $variante->stock,
            ])->all();

            $this->table(['Producto', 'Entradas', 'Vendido', 'Devuelto', 'Stock final'], $filas);
            $this->line('Pedidos en '.$tienda->slug.': '.Pedido::count());
        });
    }
}
