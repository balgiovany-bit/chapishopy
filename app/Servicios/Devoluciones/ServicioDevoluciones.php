<?php

namespace App\Servicios\Devoluciones;

use App\Enums\EstadoDevolucion;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Enums\MetodoReembolso;
use App\Jobs\CertificarDocumentoFiscal;
use App\Models\Devolucion;
use App\Models\DevolucionItem;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Dinero;
use App\Servicios\Excepciones\ReglaDevolucion;
use App\Servicios\Excepciones\ReglaFiscal;
use App\Servicios\Fiscal\ServicioDocumentosFiscales;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use App\Servicios\ServicioContadores;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Devoluciones de pedidos entregados.
 *
 * 1. registrar: la tienda indica qué renglones y cantidades vuelven, si cada
 *    uno reingresa al inventario y si devuelve el envío. No mueve nada.
 * 2. aprobar: en una transacción, con el pedido y sus renglones bloqueados,
 *    vuelve a comprobar que no se devuelva más de lo vendido, reingresa el
 *    stock marcado, suma cantidad_devuelta, crea la NCRE (que se certifica en
 *    la cola) y, si ya volvió todo, pasa el pedido a DEVUELTO.
 * 3. registrarReembolso: la tienda devuelve el dinero fuera del sistema (su
 *    pasarela o su banco) y aquí solo se registra cómo y cuánto.
 *
 * Lo que se acredita por un renglón es su parte del total facturado, descuento
 * incluido; la última devolución de un renglón se lleva exactamente lo que
 * queda, así que la suma de las notas nunca se aparta de la factura.
 */
class ServicioDevoluciones
{
    public function __construct(
        private readonly ServicioContadores $contadores,
        private readonly ServicioInventario $inventario,
        private readonly ServicioEstadosPedido $estados,
        private readonly ServicioDocumentosFiscales $documentos,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    /**
     * @param  array<int, array{cantidad: int, reingresa: bool}>  $renglones  pedido_item_id => qué vuelve
     *
     * @throws ReglaDevolucion
     */
    public function registrar(Pedido $pedido, array $renglones, string $motivo, bool $devolverEnvio, User $usuario): Devolucion
    {
        return DB::transaction(function () use ($pedido, $renglones, $motivo, $devolverEnvio) {
            $bloqueado = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado !== EstadoPedido::Entregado) {
                throw new ReglaDevolucion('Solo se registra la devolución de un pedido entregado.');
            }
            $this->facturaCertificada($bloqueado);

            $renglones = array_filter($renglones, fn (array $renglon) => $renglon['cantidad'] > 0);
            $items = $this->renglonesDelPedido($bloqueado, array_keys($renglones));
            $this->comprobarDisponibles($items, $renglones);

            if ($devolverEnvio) {
                $this->comprobarEnvio($bloqueado);
            }
            if ($renglones === [] && ! $devolverEnvio) {
                throw new ReglaDevolucion('Indique al menos un producto o el envío.', 'items');
            }

            $devolucion = new Devolucion(['motivo' => $motivo, 'monto_envio' => $devolverEnvio ? $bloqueado->costo_envio : '0.00']);
            $devolucion->forceFill([
                'pedido_id' => $bloqueado->id,
                'numero' => $this->contadores->siguiente('devoluciones'),
                'estado' => EstadoDevolucion::Solicitada,
            ])->save();

            $totales = $this->documentos->totalesFacturadosPorRenglon($bloqueado);
            foreach ($items as $item) {
                $renglon = new DevolucionItem([
                    'cantidad' => $renglones[$item->id]['cantidad'],
                    'monto' => $this->montoAcreditado($item, $renglones[$item->id]['cantidad'], $totales[$item->id]),
                    'reingresa_stock' => $renglones[$item->id]['reingresa'],
                ]);
                $renglon->devolucion()->associate($devolucion);
                $renglon->pedidoItem()->associate($item);
                $renglon->save();
            }

            $this->auditoria->registrar(EventoAuditoria::DevolucionRegistrada, $devolucion, ['pedido' => $bloqueado->numero, 'numero' => $devolucion->numero]);

            return $devolucion;
        });
    }

    /** @throws ReglaDevolucion */
    public function aprobar(Devolucion $devolucion, User $usuario): Devolucion
    {
        return DB::transaction(function () use ($devolucion, $usuario) {
            $bloqueada = Devolucion::whereKey($devolucion->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->estado !== EstadoDevolucion::Solicitada) {
                throw new ReglaDevolucion('Esta devolución ya no está por revisar.');
            }

            // Mismo orden de bloqueo que la compra: pedido y después sus renglones por id.
            $pedido = Pedido::whereKey($bloqueada->pedido_id)->lockForUpdate()->firstOrFail();
            $renglones = $bloqueada->items()->orderBy('pedido_item_id')->get();
            $items = PedidoItem::where('pedido_id', $pedido->id)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->comprobarDisponibles(
                $renglones->map(fn ($renglon) => $items[$renglon->pedido_item_id]),
                $renglones->mapWithKeys(fn ($renglon) => [$renglon->pedido_item_id => ['cantidad' => $renglon->cantidad]])->all(),
                'devolucion',
            );
            if (bccomp($bloqueada->monto_envio, '0', 2) === 1) {
                $this->comprobarEnvio($pedido, 'devolucion', $bloqueada->id);
            }

            // El monto se recalcula al aprobar: otra devolución pudo aprobarse entre medio.
            $totales = $this->documentos->totalesFacturadosPorRenglon($pedido);
            foreach ($renglones as $renglon) {
                $item = $items[$renglon->pedido_item_id];
                $renglon->forceFill(['monto' => $this->montoAcreditado($item, $renglon->cantidad, $totales[$item->id])])->save();

                $item->forceFill(['cantidad_devuelta' => $item->cantidad_devuelta + $renglon->cantidad])->save();

                if ($renglon->reingresa_stock && $item->variante_id !== null) {
                    $this->inventario->reingresar($item->variante()->firstOrFail(), $renglon->cantidad, $bloqueada, $usuario);
                }
            }

            $bloqueada->forceFill(['estado' => EstadoDevolucion::Aprobada, 'autorizada_por' => $usuario->id])->save();
            $bloqueada->setRelation('pedido', $pedido);

            try {
                $nota = $this->documentos->prepararNotaDeDevolucion($bloqueada);
            } catch (ReglaFiscal $e) {
                throw new ReglaDevolucion($e->getMessage());
            }

            if ($items->every(fn (PedidoItem $item) => $item->cantidad_devuelta >= $item->cantidad)) {
                $this->estados->marcarDevuelto($pedido, $usuario, "Devolución #{$bloqueada->numero}: se devolvió todo el pedido.");
            }

            $this->auditoria->registrar(EventoAuditoria::DevolucionAprobada, $bloqueada, [
                'pedido' => $pedido->numero,
                'numero' => $bloqueada->numero,
                'total' => $bloqueada->load('items')->total(),
            ]);

            CertificarDocumentoFiscal::dispatch($nota->tienda_id, $nota->id)->afterCommit();

            return $bloqueada;
        });
    }

    /** @throws ReglaDevolucion */
    public function rechazar(Devolucion $devolucion, User $usuario): void
    {
        DB::transaction(function () use ($devolucion) {
            $bloqueada = Devolucion::whereKey($devolucion->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->estado !== EstadoDevolucion::Solicitada) {
                throw new ReglaDevolucion('Esta devolución ya no está por revisar.');
            }

            $bloqueada->forceFill(['estado' => EstadoDevolucion::Rechazada])->save();
            $this->auditoria->registrar(EventoAuditoria::DevolucionRechazada, $bloqueada, ['numero' => $bloqueada->numero]);
        });
    }

    /** @throws ReglaDevolucion */
    public function registrarReembolso(Devolucion $devolucion, MetodoReembolso $metodo, string $monto, User $usuario): void
    {
        DB::transaction(function () use ($devolucion, $metodo, $monto) {
            $bloqueada = Devolucion::with('items')->whereKey($devolucion->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->estado !== EstadoDevolucion::Aprobada) {
                throw new ReglaDevolucion('El reembolso se registra sobre una devolución aprobada y aún sin reembolsar.');
            }
            if (bccomp($monto, $bloqueada->total(), 2) === 1) {
                throw new ReglaDevolucion('El reembolso no puede superar lo acreditado (Q'.$bloqueada->total().').', 'monto_reembolsado');
            }

            $bloqueada->forceFill([
                'estado' => EstadoDevolucion::Completada,
                'metodo_reembolso' => $metodo,
                'monto_reembolsado' => $monto,
            ])->save();

            $this->auditoria->registrar(EventoAuditoria::ReembolsoRegistrado, $bloqueada, ['numero' => $bloqueada->numero, 'metodo' => $metodo, 'monto' => $monto]);
        });
    }

    /**
     * Unidades de cada renglón que aún se pueden devolver.
     *
     * @return array<int, int> pedido_item_id => unidades
     */
    public function disponibles(Pedido $pedido): array
    {
        return $pedido->items->mapWithKeys(fn (PedidoItem $item) => [$item->id => $item->cantidad - $item->cantidad_devuelta])->all();
    }

    /** El envío se puede devolver si se cobró y ninguna otra devolución aplicada o pendiente lo incluye. */
    public function envioDevolvible(Pedido $pedido, ?int $excepto = null): bool
    {
        return bccomp($pedido->costo_envio, '0', 2) === 1
            && Devolucion::where('pedido_id', $pedido->id)
                ->when($excepto, fn ($consulta) => $consulta->whereKeyNot($excepto))
                ->whereIn('estado', [EstadoDevolucion::Solicitada, EstadoDevolucion::Aprobada, EstadoDevolucion::Completada])
                ->where('monto_envio', '>', 0)
                ->doesntExist();
    }

    /**
     * Parte del total facturado del renglón: proporcional a las unidades, y
     * exactamente lo que queda cuando se devuelven las últimas.
     */
    private function montoAcreditado(PedidoItem $item, int $cantidad, string $totalFacturado): string
    {
        if ($cantidad === $item->cantidad - $item->cantidad_devuelta) {
            $yaAcreditado = DevolucionItem::where('pedido_item_id', $item->id)
                ->whereHas('devolucion', fn ($consulta) => $consulta->whereIn('estado', [EstadoDevolucion::Aprobada, EstadoDevolucion::Completada]))
                ->pluck('monto')->all();

            return Dinero::restar($totalFacturado, Dinero::sumar(...$yaAcreditado));
        }

        return Dinero::redondear(bcdiv(bcmul($totalFacturado, (string) $cantidad, 6), (string) $item->cantidad, 6));
    }

    /** @return Collection<int, PedidoItem> */
    private function renglonesDelPedido(Pedido $pedido, array $ids): Collection
    {
        $items = PedidoItem::where('pedido_id', $pedido->id)->whereIn('id', $ids)->orderBy('id')->get();

        if ($items->count() !== count($ids)) {
            throw new ReglaDevolucion('Uno de los productos no pertenece a este pedido.', 'items');
        }

        return $items;
    }

    /** @param  array<int, array{cantidad: int}>  $renglones */
    private function comprobarDisponibles(Collection $items, array $renglones, string $campo = 'items'): void
    {
        foreach ($items as $item) {
            $disponible = $item->cantidad - $item->cantidad_devuelta;

            if ($renglones[$item->id]['cantidad'] > $disponible) {
                throw new ReglaDevolucion($disponible === 0
                    ? "Ya se devolvió todo «{$item->nombre_producto}»."
                    : "Solo quedan {$disponible} unidades de «{$item->nombre_producto}» por devolver.", $campo);
            }
        }
    }

    private function comprobarEnvio(Pedido $pedido, string $campo = 'devolver_envio', ?int $excepto = null): void
    {
        if (! $this->envioDevolvible($pedido, $excepto)) {
            throw new ReglaDevolucion('El envío de este pedido no se cobró o ya se incluyó en otra devolución.', $campo);
        }
    }

    private function facturaCertificada(Pedido $pedido): void
    {
        try {
            $this->documentos->facturaCertificada($pedido);
        } catch (ReglaFiscal $e) {
            throw new ReglaDevolucion($e->getMessage());
        }
    }
}
