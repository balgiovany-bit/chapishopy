<?php

namespace App\Servicios\Plataforma;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EstadoPedido;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use Illuminate\Support\Facades\Cache;

/**
 * Agregados de la plataforma para su tablero: pedidos pagados, monto vendido
 * y facturas emitidas en los últimos 30 días, de todas las tiendas.
 *
 * No existe forma de consultar sin ámbito de tienda: se recorre tienda por
 * tienda dentro de su ámbito y solo se suman números. Nunca sale una fila de
 * un comercio. Se guarda diez minutos en caché.
 */
class ServicioMetricasPlataforma
{
    public function __construct(private readonly ContextoTienda $contexto) {}

    /** @return array{pedidos: int, vendido: string, facturas: int} */
    public function ultimos30Dias(): array
    {
        return Cache::remember('plataforma:metricas:30-dias', now()->addMinutes(10), function () {
            $desde = now()->subDays(30);
            $pagados = array_values(array_filter(EstadoPedido::cases(), fn (EstadoPedido $estado) => $estado->fuePagado()));
            $totales = ['pedidos' => 0, 'vendido' => '0.00', 'facturas' => 0];

            Tienda::orderBy('id')->each(function (Tienda $tienda) use ($desde, $pagados, &$totales) {
                $this->contexto->ejecutarEn($tienda, function () use ($desde, $pagados, &$totales) {
                    $pedidos = Pedido::whereIn('estado', $pagados)->where('created_at', '>=', $desde);
                    $totales['pedidos'] += (clone $pedidos)->count();
                    $totales['vendido'] = bcadd($totales['vendido'], (string) ((clone $pedidos)->sum('total') ?: '0'), 2);
                    $totales['facturas'] += DocumentoFiscal::where('estado', EstadoDocumentoFiscal::Certificado)
                        ->where('tipo_dte', '!=', 'NCRE')->where('created_at', '>=', $desde)->count();
                });
            });

            return $totales;
        });
    }
}
