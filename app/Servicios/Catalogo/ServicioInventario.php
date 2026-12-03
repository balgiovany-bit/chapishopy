<?php

namespace App\Servicios\Catalogo;

use App\Enums\TipoMovimientoInventario;
use App\Models\MovimientoInventario;
use App\Models\User;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use App\Servicios\Vitrina\CacheVitrina;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * El único camino para cambiar el stock. Cada cambio es una sentencia atómica
 * y deja su fila en movimientos_inventario.
 *
 * Leer y descontar es una sola operación: descontar() actualiza solo si hay
 * stock suficiente y revisa las filas afectadas. Nunca se lee, se compara en
 * PHP y después se actualiza.
 */
class ServicioInventario
{
    public function __construct(
        private readonly CacheVitrina $cacheVitrina,
        private readonly ContextoTienda $contexto,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    public function entrada(Variante $variante, int $cantidad, ?User $usuario = null, ?string $nota = null, ?Model $referencia = null): void
    {
        if ($cantidad <= 0) {
            throw new ReglaCatalogo('La cantidad de una entrada debe ser mayor que cero.');
        }

        DB::transaction(function () use ($variante, $cantidad, $usuario, $nota, $referencia) {
            Variante::whereKey($variante->id)->increment('stock', $cantidad);
            $this->registrar($variante, TipoMovimientoInventario::Entrada, $cantidad, $usuario, $nota, $referencia);
        });
    }

    /**
     * Descuenta solo si alcanza, en una sola sentencia. Devuelve false si no
     * había stock suficiente; en ese caso no cambia nada.
     */
    public function descontar(Variante $variante, int $cantidad, TipoMovimientoInventario $tipo, ?Model $referencia = null, ?User $usuario = null): bool
    {
        if ($cantidad <= 0) {
            throw new ReglaCatalogo('La cantidad a descontar debe ser mayor que cero.');
        }

        return DB::transaction(function () use ($variante, $cantidad, $tipo, $referencia, $usuario) {
            $afectadas = Variante::whereKey($variante->id)->where('stock', '>=', $cantidad)->decrement('stock', $cantidad);

            if ($afectadas === 0) {
                return false;
            }

            $this->registrar($variante, $tipo, -$cantidad, $usuario, null, $referencia);

            // Ya descontado: leer el resultado solo sirve para avisar, no para decidir.
            $quedan = (int) Variante::whereKey($variante->id)->value('stock');
            $this->notificaciones->stockBajo($variante, $quedan + $cantidad, $quedan);

            return true;
        });
    }

    /**
     * Devuelve al inventario lo que apartó un pedido que no se completó
     * (cancelado o vencido). El llamador garantiza que ocurre una sola vez
     * por pedido (pedidos.stock_liberado_at).
     */
    /** Unidades devueltas por el comprador que vuelven a venderse. La variante puede estar dada de baja. */
    public function reingresar(Variante $variante, int $cantidad, Model $referencia, ?User $usuario = null): void
    {
        if ($cantidad <= 0) {
            throw new ReglaCatalogo('La cantidad a reingresar debe ser mayor que cero.');
        }

        DB::transaction(function () use ($variante, $cantidad, $referencia, $usuario) {
            Variante::withTrashed()->whereKey($variante->id)->increment('stock', $cantidad);
            $this->registrar($variante, TipoMovimientoInventario::Devolucion, $cantidad, $usuario, null, $referencia);
        });
    }

    public function liberar(Variante $variante, int $cantidad, Model $referencia, ?User $usuario = null): void
    {
        if ($cantidad <= 0) {
            throw new ReglaCatalogo('La cantidad a liberar debe ser mayor que cero.');
        }

        DB::transaction(function () use ($variante, $cantidad, $referencia, $usuario) {
            Variante::withTrashed()->whereKey($variante->id)->increment('stock', $cantidad);
            $this->registrar($variante, TipoMovimientoInventario::Liberacion, $cantidad, $usuario, null, $referencia);
        });
    }

    /** Lleva el stock a un valor contado a mano; el movimiento guarda la diferencia. */
    public function ajustarA(Variante $variante, int $nuevoStock, ?User $usuario = null, ?string $nota = null): void
    {
        if ($nuevoStock < 0) {
            throw new ReglaCatalogo('El stock no puede ser negativo.');
        }

        DB::transaction(function () use ($variante, $nuevoStock, $usuario, $nota) {
            $bloqueada = Variante::whereKey($variante->id)->lockForUpdate()->firstOrFail();
            $diferencia = $nuevoStock - $bloqueada->stock;

            if ($diferencia === 0) {
                return;
            }

            $bloqueada->forceFill(['stock' => $nuevoStock])->save();
            $this->registrar($variante, TipoMovimientoInventario::Ajuste, $diferencia, $usuario, $nota);
        });
    }

    private function registrar(
        Variante $variante,
        TipoMovimientoInventario $tipo,
        int $cantidad,
        ?User $usuario,
        ?string $nota,
        ?Model $referencia = null,
    ): void {
        // Dentro de la misma transacción: la fila sigue bloqueada por la actualización.
        $resultante = (int) Variante::withTrashed()->whereKey($variante->id)->value('stock');

        $movimiento = new MovimientoInventario([
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'stock_resultante' => $resultante,
            'referencia_tipo' => $referencia ? $referencia::class : null,
            'referencia_id' => $referencia?->getKey(),
            'nota' => $nota,
        ]);
        $movimiento->variante()->associate($variante);
        $movimiento->usuario()->associate($usuario);
        $movimiento->save();

        $variante->setAttribute('stock', $resultante);

        // increment y decrement no disparan eventos de Eloquent: la vitrina se invalida aquí.
        $this->cacheVitrina->invalidar((int) $this->contexto->id());
    }
}
