<?php

namespace App\Servicios\Panel;

use App\Enums\EstadoDevolucion;
use App\Enums\EstadoDocumentoFiscal;
use App\Enums\PeriodoEstadisticas;
use App\Enums\TipoDte;
use App\Models\Devolucion;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Variante;
use App\Servicios\Dinero;
use Carbon\CarbonImmutable;

/**
 * Estadísticas del comercio: ventas del periodo, sus productos más vendidos,
 * un resumen contable (facturado, IVA, devoluciones) y el inventario en
 * unidades y en dinero. Todo con consultas Eloquent con ámbito de tienda; los
 * montos se suman con bcmath, nunca con float.
 */
class ServicioEstadisticas
{
    private const PRODUCTOS_DESTACADOS = 5;

    /** @return array<string, mixed> */
    public function para(PeriodoEstadisticas $periodo, ?CarbonImmutable $ahora = null): array
    {
        $zona = (string) config('app.zona_horaria_visual');
        $ahora = ($ahora ?? CarbonImmutable::now())->setTimezone($zona);
        [$desde, $hasta] = $periodo->rango($ahora);
        $rango = [$desde->utc(), $hasta->utc()];

        $ventas = $this->ventas($rango, $periodo, $desde, $hasta, $zona);
        $devoluciones = $this->devoluciones($rango);

        return [
            'periodo' => $periodo,
            'desde' => $desde,
            'hasta' => $hasta->subDay(),
            'ventas' => $ventas['resumen'],
            'serie' => $ventas['serie'],
            'productos' => $this->productosMasVendidos($rango),
            'contabilidad' => [
                'bruto' => $ventas['resumen']['total'],
                'devoluciones' => $devoluciones['total'],
                'cantidadDevoluciones' => $devoluciones['cantidad'],
                'neto' => Dinero::restar($ventas['resumen']['total'], $devoluciones['total']),
                'comision' => $ventas['resumen']['comision'],
            ] + $this->documentosFiscales($rango),
            'inventario' => $this->inventario(),
        ];
    }

    /**
     * Pedidos cobrados del periodo (un contra entrega en camino todavía no es
     * una venta) y la serie para la gráfica, con un punto por día o por mes,
     * también los que quedaron en cero.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $rango
     * @return array{resumen: array<string, mixed>, serie: list<array{etiqueta: string, detalle: string, monto: string, pedidos: int, proporcion: int}>}
     */
    private function ventas(array $rango, PeriodoEstadisticas $periodo, CarbonImmutable $desde, CarbonImmutable $hasta, string $zona): array
    {
        $formato = $periodo->porMes() ? 'Y-m' : 'Y-m-d';
        $puntos = [];
        for ($dia = $desde; $dia < $hasta; $dia = $periodo->porMes() ? $dia->addMonth() : $dia->addDay()) {
            $puntos[$dia->format($formato)] = ['fecha' => $dia, 'monto' => '0.00', 'pedidos' => 0];
        }

        $total = $descuentos = $envios = $comision = '0.00';
        $pedidos = 0;
        Pedido::cobrados()
            ->where('created_at', '>=', $rango[0])->where('created_at', '<', $rango[1])
            ->select(['id', 'tienda_id', 'total', 'descuento', 'costo_envio', 'comision_plataforma', 'created_at'])
            ->lazyById(500)
            ->each(function (Pedido $pedido) use (&$total, &$descuentos, &$envios, &$comision, &$pedidos, &$puntos, $formato, $zona) {
                $pedidos++;
                $total = Dinero::sumar($total, (string) $pedido->total);
                $descuentos = Dinero::sumar($descuentos, (string) $pedido->descuento);
                $envios = Dinero::sumar($envios, (string) $pedido->costo_envio);
                $comision = Dinero::sumar($comision, (string) ($pedido->comision_plataforma ?? '0.00'));

                $clave = $pedido->created_at->setTimezone($zona)->format($formato);
                if (isset($puntos[$clave])) {
                    $puntos[$clave]['monto'] = Dinero::sumar($puntos[$clave]['monto'], (string) $pedido->total);
                    $puntos[$clave]['pedidos']++;
                }
            });

        $maximo = array_reduce($puntos, fn (string $max, array $punto) => Dinero::maximo($max, $punto['monto']), '0.00');
        $serie = array_values(array_map(fn (array $punto) => [
            'etiqueta' => $periodo->porMes() ? $punto['fecha']->translatedFormat('M') : $punto['fecha']->format('j'),
            'detalle' => $periodo->porMes() ? $punto['fecha']->translatedFormat('F Y') : $punto['fecha']->translatedFormat('l j \d\e F'),
            'monto' => $punto['monto'],
            'pedidos' => $punto['pedidos'],
            // Solo para la altura de la barra: no es un monto.
            'proporcion' => bccomp($maximo, '0', 2) === 0 ? 0 : (int) bcdiv(bcmul($punto['monto'], '100', 2), $maximo, 0),
        ], $puntos));

        return [
            'resumen' => [
                'total' => $total,
                'pedidos' => $pedidos,
                'ticket' => $pedidos === 0 ? '0.00' : Dinero::redondear(bcdiv($total, (string) $pedidos, 6)),
                'descuentos' => $descuentos,
                'envios' => $envios,
                'comision' => $comision,
                'unidades' => (int) PedidoItem::whereHas('pedido', fn ($consulta) => $consulta->cobrados()->where('created_at', '>=', $rango[0])->where('created_at', '<', $rango[1]))->sum('cantidad'),
            ],
            'serie' => $serie,
        ];
    }

    /**
     * Los más vendidos por unidades, con el nombre congelado en el pedido (un
     * producto renombrado o retirado sigue contando con el nombre que se vendió).
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $rango
     * @return list<array{nombre: string, unidades: int, monto: string}>
     */
    private function productosMasVendidos(array $rango): array
    {
        $productos = [];
        PedidoItem::whereHas('pedido', fn ($consulta) => $consulta->cobrados()->where('created_at', '>=', $rango[0])->where('created_at', '<', $rango[1]))
            ->select(['id', 'tienda_id', 'pedido_id', 'nombre_producto', 'cantidad', 'subtotal'])
            ->lazyById(500)
            ->each(function (PedidoItem $item) use (&$productos) {
                $nombre = $item->nombre_producto;
                $productos[$nombre] ??= ['nombre' => $nombre, 'unidades' => 0, 'monto' => '0.00'];
                $productos[$nombre]['unidades'] += $item->cantidad;
                $productos[$nombre]['monto'] = Dinero::sumar($productos[$nombre]['monto'], (string) $item->subtotal);
            });

        usort($productos, fn (array $a, array $b) => ($b['unidades'] <=> $a['unidades']) ?: bccomp($b['monto'], $a['monto'], 2));

        return array_slice($productos, 0, self::PRODUCTOS_DESTACADOS);
    }

    /**
     * Devoluciones aplicadas (ya movieron stock y acreditaron) registradas en el periodo.
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $rango
     * @return array{total: string, cantidad: int}
     */
    private function devoluciones(array $rango): array
    {
        $total = '0.00';
        $cantidad = 0;
        Devolucion::whereIn('estado', [EstadoDevolucion::Aprobada, EstadoDevolucion::Completada])
            ->where('created_at', '>=', $rango[0])->where('created_at', '<', $rango[1])
            ->select(['id', 'tienda_id', 'monto_envio'])
            ->with('items:id,tienda_id,devolucion_id,monto')
            ->lazyById(200)
            ->each(function (Devolucion $devolucion) use (&$total, &$cantidad) {
                $cantidad++;
                $total = Dinero::sumar($total, $devolucion->total());
            });

        return ['total' => $total, 'cantidad' => $cantidad];
    }

    /**
     * Lo certificado ante la SAT en el periodo: facturas por un lado y notas de
     * crédito por el otro. El IVA del periodo es el de las facturas menos el de
     * las notas. Una factura de pequeño contribuyente no desglosa IVA (va en 0).
     *
     * @param  array{0: CarbonImmutable, 1: CarbonImmutable}  $rango
     * @return array{facturas: array{cantidad: int, gravable: string, iva: string, total: string}, notas: array{cantidad: int, gravable: string, iva: string, total: string}, ivaNeto: string}
     */
    private function documentosFiscales(array $rango): array
    {
        $vacio = ['cantidad' => 0, 'gravable' => '0.00', 'iva' => '0.00', 'total' => '0.00'];
        $grupos = ['facturas' => $vacio, 'notas' => $vacio];

        DocumentoFiscal::where('estado', EstadoDocumentoFiscal::Certificado)
            ->where('fecha_certificacion', '>=', $rango[0])->where('fecha_certificacion', '<', $rango[1])
            ->select(['id', 'tienda_id', 'tipo_dte', 'monto_gravable', 'monto_iva', 'total'])
            ->lazyById(500)
            ->each(function (DocumentoFiscal $documento) use (&$grupos) {
                $grupo = $documento->tipo_dte === TipoDte::Ncre ? 'notas' : 'facturas';
                $grupos[$grupo]['cantidad']++;
                $grupos[$grupo]['gravable'] = Dinero::sumar($grupos[$grupo]['gravable'], (string) $documento->monto_gravable);
                $grupos[$grupo]['iva'] = Dinero::sumar($grupos[$grupo]['iva'], (string) $documento->monto_iva);
                $grupos[$grupo]['total'] = Dinero::sumar($grupos[$grupo]['total'], (string) $documento->total);
            });

        return $grupos + ['ivaNeto' => Dinero::restar($grupos['facturas']['iva'], $grupos['notas']['iva'])];
    }

    /**
     * Inventario de hoy: variantes activas de productos no retirados, publicados
     * o no (es mercadería en bodega). El valor es a precio de venta, porque la
     * tienda no registra su costo.
     *
     * @return array{unidades: int, valor: string, variantes: int, agotadas: int, stockBajo: int}
     */
    private function inventario(): array
    {
        $resumen = ['unidades' => 0, 'valor' => '0.00', 'variantes' => 0, 'agotadas' => 0, 'stockBajo' => 0];
        $umbral = (int) config('plataforma.stock_bajo');

        Variante::where('activa', true)->whereHas('producto')
            ->select(['id', 'tienda_id', 'stock', 'precio'])
            ->lazyById(500)
            ->each(function (Variante $variante) use (&$resumen, $umbral) {
                $resumen['variantes']++;
                if ($variante->stock <= 0) {
                    $resumen['agotadas']++;

                    return;
                }
                if ($variante->stock <= $umbral) {
                    $resumen['stockBajo']++;
                }
                $resumen['unidades'] += $variante->stock;
                $resumen['valor'] = Dinero::sumar($resumen['valor'], Dinero::multiplicar((string) $variante->precio, $variante->stock));
            });

        return $resumen;
    }
}
