<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoDevolucion;
use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EstadoPedido;
use App\Enums\EstadoResena;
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
        $pagados = Pedido::whereIn('estado', $this->estadosPagados())->where('created_at', '>=', now()->subDays(30));

        return [
            'ventas' => Dinero::sumar((string) ((clone $pagados)->sum('total') ?: '0'), '0.00'),
            'pedidosPagados' => (clone $pagados)->count(),
            'pendientes' => array_filter([
                'Pedidos por despachar' => ['cantidad' => Pedido::whereIn('estado', [EstadoPedido::Pagado, EstadoPedido::EnPreparacion])->count(), 'ruta' => route('panel.pedidos.index', ['estado' => EstadoPedido::Pagado->value])],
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

    /** @return list<EstadoPedido> */
    private function estadosPagados(): array
    {
        return array_values(array_filter(EstadoPedido::cases(), fn (EstadoPedido $estado) => $estado->fuePagado()));
    }
}
