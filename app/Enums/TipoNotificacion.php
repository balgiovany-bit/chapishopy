<?php

namespace App\Enums;

/** Lo que avisa la campanita. TiendaNueva y SolicitudSoporte, en la plataforma; los demás, en el panel. */
enum TipoNotificacion: string
{
    case PedidoNuevo = 'pedido_nuevo';
    case ComprobantePorValidar = 'comprobante_por_validar';
    case StockBajo = 'stock_bajo';
    case FacturaRechazada = 'factura_rechazada';
    case RespuestaSoporte = 'respuesta_soporte';
    case TiendaNueva = 'tienda_nueva';
    case SolicitudSoporte = 'solicitud_soporte';
    case ContraEntregaSinAtender = 'contra_entrega_sin_atender';
    case QuejaComprador = 'queja_comprador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PedidoNuevo => 'Pedido nuevo',
            self::ComprobantePorValidar => 'Comprobante por validar',
            self::StockBajo => 'Stock bajo',
            self::FacturaRechazada => 'Factura rechazada',
            self::RespuestaSoporte => 'Respuesta de soporte',
            self::TiendaNueva => 'Tienda nueva',
            self::SolicitudSoporte => 'Solicitud de soporte',
            self::ContraEntregaSinAtender => 'Contra entrega sin atender',
            self::QuejaComprador => 'Queja de un comprador',
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::PedidoNuevo, self::ContraEntregaSinAtender => 'bolsa',
            self::ComprobantePorValidar => 'documento',
            self::StockBajo => 'etiqueta',
            self::FacturaRechazada => 'alerta',
            self::RespuestaSoporte, self::SolicitudSoporte, self::QuejaComprador => 'soporte',
            self::TiendaNueva => 'tienda',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::FacturaRechazada => 'peligro',
            self::StockBajo, self::ComprobantePorValidar, self::ContraEntregaSinAtender, self::QuejaComprador => 'aviso',
            default => 'info',
        };
    }
}
