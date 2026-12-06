<?php

namespace App\Servicios\Exportacion;

use App\Enums\EventoAuditoria;
use App\Enums\PeriodoEstadisticas;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Panel\ServicioEstadisticas;
use Carbon\CarbonInterface;

/**
 * Exportar a Excel: pedidos, clientes, productos y el resumen contable de la
 * tienda activa, como filas listas para un CSV. Todo pasa por el ámbito de la
 * tienda; los montos salen tal como están guardados (cadenas con dos
 * decimales), y cada celda de texto pasa por CeldaCsv para que Excel no
 * ejecute fórmulas escritas por un comprador. Cada exportación queda en la
 * bitácora con su tipo y cuántas filas llevó, sin los datos.
 */
class ServicioExportacion
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioEstadisticas $estadisticas,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    /**
     * @param  array{estado?: ?string, buscar?: ?string}  $filtros
     * @return array{archivo: string, filas: list<list<string|int>>}
     */
    public function pedidos(array $filtros): array
    {
        $filas = [[
            'Número', 'Fecha', 'Estado', 'Cliente', 'Correo', 'Teléfono', 'Entrega', 'Departamento', 'Municipio', 'Dirección',
            'Subtotal', 'Descuento', 'Envío', 'Total', 'Forma de pago', 'NIT', 'Nombre para la factura', 'Cupón', 'Empresa de envío', 'Guía',
        ]];

        Pedido::query()
            ->select([
                'id', 'tienda_id', 'cliente_id', 'numero', 'estado', 'metodo_entrega', 'departamento_id', 'municipio_id', 'direccion_entrega',
                'subtotal', 'descuento', 'costo_envio', 'total', 'nit_facturacion', 'nombre_facturacion', 'cupon_id', 'courier', 'guia_envio', 'created_at',
            ])
            ->with([
                'cliente:id,tienda_id,nombre,email,telefono',
                'departamento:id,nombre',
                'municipio:id,nombre',
                'cupon:id,tienda_id,codigo',
                'pagos:id,tienda_id,pedido_id,metodo',
            ])
            ->filtrados($filtros)
            ->lazyById(500)
            ->each(function (Pedido $pedido) use (&$filas) {
                $filas[] = [
                    $pedido->numero,
                    $this->fecha($pedido->created_at),
                    $pedido->estado->etiqueta(),
                    $pedido->cliente?->nombre ?? '',
                    $pedido->cliente?->email ?? '',
                    $pedido->cliente?->telefono ?? '',
                    $pedido->metodo_entrega->etiqueta(),
                    $pedido->departamento?->nombre ?? '',
                    $pedido->municipio?->nombre ?? '',
                    $pedido->direccion_entrega ?? '',
                    (string) $pedido->subtotal,
                    (string) $pedido->descuento,
                    (string) $pedido->costo_envio,
                    (string) $pedido->total,
                    $pedido->pagos->last()?->metodo->etiqueta() ?? '',
                    $pedido->nit_facturacion ?? '',
                    $pedido->nombre_facturacion ?? '',
                    $pedido->cupon?->codigo ?? '',
                    $pedido->courier ?? '',
                    $pedido->guia_envio ?? '',
                ];
            });

        return $this->resultado('pedidos', $filas);
    }

    /** @return array{archivo: string, filas: list<list<string|int>>} */
    public function clientes(?string $buscar, bool $promociones): array
    {
        $filas = [[
            'Nombre', 'Correo', 'Teléfono', 'NIT', 'Correo confirmado', 'Acepta promociones',
            'Pedidos', 'Pedidos pagados', 'Total comprado', 'Último pedido', 'Cliente desde',
        ]];

        Cliente::query()
            ->select(['id', 'tienda_id', 'nombre', 'email', 'telefono', 'nit', 'acepta_marketing', 'email_verified_at', 'created_at'])
            ->conTotales()
            ->filtrados($buscar, $promociones)
            ->lazyById(500)
            ->each(function (Cliente $cliente) use (&$filas) {
                $filas[] = [
                    $cliente->nombre,
                    $cliente->email,
                    $cliente->telefono ?? '',
                    $cliente->nit ?? '',
                    $cliente->email_verified_at === null ? 'No' : 'Sí',
                    $cliente->acepta_marketing ? 'Sí' : 'No',
                    (int) $cliente->pedidos_count,
                    (int) $cliente->pedidos_pagados,
                    $cliente->total_comprado === null ? '0.00' : (string) $cliente->total_comprado,
                    $cliente->ultimo_pedido_at === null ? '' : $this->fecha($cliente->ultimo_pedido_at),
                    $this->fecha($cliente->created_at),
                ];
            });

        return $this->resultado('clientes', $filas);
    }

    /**
     * Una fila por variante: es donde viven el precio, el costo y las existencias.
     *
     * @return array{archivo: string, filas: list<list<string|int>>}
     */
    public function productos(): array
    {
        $filas = [[
            'Producto', 'Variante', 'SKU', 'Categoría', 'Marca', 'Precio', 'Precio antes', 'Costo', 'Existencias',
            'Variante activa', 'Publicado', 'Solo vitrina',
        ]];

        Producto::query()
            ->select(['id', 'tienda_id', 'categoria_id', 'marca_id', 'nombre', 'activo', 'solo_vitrina'])
            ->with([
                'categoria:id,tienda_id,nombre',
                'marca:id,tienda_id,nombre',
                'variantes' => fn ($variantes) => $variantes
                    ->select(['id', 'tienda_id', 'producto_id', 'sku', 'precio', 'precio_comparacion', 'costo', 'stock', 'activa'])
                    ->with('valores')
                    ->orderBy('id'),
            ])
            ->lazyById(200)
            ->each(function (Producto $producto) use (&$filas) {
                $producto->variantes->each(function (Variante $variante) use ($producto, &$filas) {
                    $filas[] = [
                        $producto->nombre,
                        $variante->descripcion(),
                        $variante->sku,
                        $producto->categoria?->nombre ?? '',
                        $producto->marca?->nombre ?? '',
                        (string) $variante->precio,
                        $variante->precio_comparacion === null ? '' : (string) $variante->precio_comparacion,
                        $variante->costo === null ? '' : (string) $variante->costo,
                        (int) $variante->stock,
                        $variante->activa ? 'Sí' : 'No',
                        $producto->activo ? 'Sí' : 'No',
                        $producto->solo_vitrina ? 'Sí' : 'No',
                    ];
                });
            });

        return $this->resultado('productos', $filas);
    }

    /**
     * El resumen para el contador, con las mismas cifras de Estadísticas, y
     * debajo las ventas día por día (o mes por mes) del periodo.
     *
     * @return array{archivo: string, filas: list<list<string|int>>}
     */
    public function contabilidad(PeriodoEstadisticas $periodo): array
    {
        $datos = $this->estadisticas->para($periodo);
        $c = $datos['contabilidad'];
        $g = $datos['ganancia'];

        $filas = [
            ['Concepto', 'Valor'],
            ['Tienda', $this->contexto->tienda()->nombre],
            ['Periodo', $periodo->etiqueta()],
            ['Desde', $datos['desde']->format('Y-m-d')],
            ['Hasta', $datos['hasta']->format('Y-m-d')],
            ['Ventas brutas', $c['bruto']],
            ['Pedidos cobrados', $datos['ventas']['pedidos']],
            ['Descuentos', $datos['ventas']['descuentos']],
            ['Envíos cobrados', $datos['ventas']['envios']],
            ['Devoluciones', $c['devoluciones']],
            ['Ventas netas', $c['neto']],
            ['Comisión de la plataforma', $c['comision']],
            ['Facturas emitidas', $c['facturas']['cantidad']],
            ['Facturas: monto gravable', $c['facturas']['gravable']],
            ['Facturas: IVA', $c['facturas']['iva']],
            ['Facturas: total', $c['facturas']['total']],
            ['Notas de crédito emitidas', $c['notas']['cantidad']],
            ['Notas de crédito: IVA', $c['notas']['iva']],
            ['Notas de crédito: total', $c['notas']['total']],
            ['IVA neto', $c['ivaNeto']],
            ['Costo de lo vendido', $g['costo']],
            ['Ganancia', $g['ganancia']],
            ['Margen (%)', $g['margen'] ?? ''],
            [],
            [$periodo->porMes() ? 'Mes' : 'Día', 'Pedidos', 'Ventas'],
        ];
        foreach ($datos['serie'] as $punto) {
            $filas[] = [$punto['detalle'], $punto['pedidos'], $punto['monto']];
        }

        return $this->resultado('contabilidad', $filas, filasDeDatos: count($datos['serie']));
    }

    /**
     * @param  list<list<string|int>>  $filas
     * @return array{archivo: string, filas: list<list<string|int>>}
     */
    private function resultado(string $tipo, array $filas, ?int $filasDeDatos = null): array
    {
        $tienda = $this->contexto->tienda();
        $this->auditoria->registrar(EventoAuditoria::DatosExportados, datos: ['tipo' => $tipo, 'filas' => $filasDeDatos ?? count($filas) - 1]);

        return [
            'archivo' => $tipo.'-'.$tienda->slug.'-'.now()->setTimezone($this->zona())->format('Y-m-d').'.csv',
            'filas' => array_map(fn (array $fila) => array_map(CeldaCsv::segura(...), $fila), $filas),
        ];
    }

    private function fecha(CarbonInterface $fecha): string
    {
        return $fecha->copy()->setTimezone($this->zona())->format('Y-m-d H:i');
    }

    private function zona(): string
    {
        return (string) config('app.zona_horaria_visual');
    }
}
