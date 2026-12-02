<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoApartado;
use App\Enums\EstadoDevolucion;
use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\EstadoResena;
use App\Enums\MetodoPago;
use App\Models\Apartado;
use App\Models\ComprobanteTransferencia;
use App\Models\Devolucion;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\Resena;
use App\Models\Variante;
use App\Servicios\Dinero;
use Illuminate\Support\Collection;

/**
 * Lo que el tablero del comercio muestra de la tienda activa: ventas de los
 * últimos 30 días y lo que espera su atención. Solo consultas con ámbito.
 */
class ServicioResumenTienda
{
    /** @return array{ventas: string, pedidosPagados: int, pendientes: array<string, array{cantidad: int, ruta: string}>, stockBajo: Collection<int, Variante>} */
    public function resumen(): array
    {
        // Lo cobrado: un contra entrega en camino todavía no es una venta.
        $pagados = Pedido::cobrados()->where('created_at', '>=', now()->subDays(30));

        return [
            'ventas' => Dinero::sumar((string) ((clone $pagados)->sum('total') ?: '0'), '0.00'),
            'pedidosPagados' => (clone $pagados)->count(),
            'pendientes' => array_filter([
                // Pagados, en preparación, devueltos por la empresa de envío y los contra entrega por preparar.
                'Pedidos por despachar' => ['cantidad' => Pedido::where(fn ($q) => $q
                    ->whereIn('estado', [EstadoPedido::Pagado, EstadoPedido::EnPreparacion, EstadoPedido::NoEntregado])
                    ->orWhere(fn ($contraEntrega) => $contraEntrega->where('estado', EstadoPedido::Pendiente)
                        ->whereHas('pagos', fn ($pagos) => $pagos->where('metodo', MetodoPago::ContraEntrega)->where('estado', EstadoPago::Pendiente))))
                    ->count(), 'ruta' => route('panel.pedidos.index')],
                'Apartados por entregar' => ['cantidad' => Apartado::where('estado', EstadoApartado::Activo)->count(), 'ruta' => route('panel.apartados.index')],
                'Pedidos en revisión' => ['cantidad' => Pedido::where('estado', EstadoPedido::Revision)->count(), 'ruta' => route('panel.pedidos.index', ['estado' => EstadoPedido::Revision->value])],
                'Comprobantes por revisar' => ['cantidad' => ComprobanteTransferencia::whereNull('validado_at')->whereNull('rechazado_motivo')->count(), 'ruta' => route('panel.pedidos.index', ['estado' => EstadoPedido::Pendiente->value])],
                'Devoluciones por revisar' => ['cantidad' => Devolucion::where('estado', EstadoDevolucion::Solicitada)->count(), 'ruta' => route('panel.devoluciones.index', ['estado' => EstadoDevolucion::Solicitada->value])],
                'Reseñas por moderar' => ['cantidad' => Resena::where('estado', EstadoResena::Pendiente)->count(), 'ruta' => route('panel.resenas.index', ['estado' => EstadoResena::Pendiente->value])],
                'Facturas con error' => ['cantidad' => DocumentoFiscal::where('estado', EstadoDocumentoFiscal::Error)->count(), 'ruta' => route('panel.documentos.index', ['estado' => EstadoDocumentoFiscal::Error->value])],
            ], fn (array $pendiente) => $pendiente['cantidad'] > 0),
            'stockBajo' => Variante::query()
                ->select(['id', 'tienda_id', 'producto_id', 'stock', 'sku'])
                ->where('activa', true)
                ->where('stock', '<=', (int) config('plataforma.stock_bajo'))
                ->whereHas('producto', fn ($producto) => $producto->visiblesEnVitrina())
                ->with(['producto:id,tienda_id,nombre', 'valores'])
                ->orderBy('stock')
                ->limit(8)
                ->get(),
        ];
    }
}
