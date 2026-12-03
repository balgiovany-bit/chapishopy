<?php

namespace App\Enums;

/** Lo que avisa la campanita. Los cinco primeros, en el panel; los dos últimos, en la plataforma. */
enum TipoNotificacion: string
{
    case PedidoNuevo = 'pedido_nuevo';
    case ComprobantePorValidar = 'comprobante_por_validar';
    case StockBajo = 'stock_bajo';
    case FacturaRechazada = 'factura_rechazada';
    case RespuestaSoporte = 'respuesta_soporte';
    case TiendaNueva = 'tienda_nueva';
    case SolicitudSoporte = 'solicitud_soporte';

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
        };
    }

    public function icono(): string
    {
        return match ($this) {
            self::PedidoNuevo => 'bolsa',
            self::ComprobantePorValidar => 'documento',
            self::StockBajo => 'etiqueta',
            self::FacturaRechazada => 'alerta',
            self::RespuestaSoporte, self::SolicitudSoporte => 'soporte',
            self::TiendaNueva => 'tienda',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::FacturaRechazada => 'peligro',
            self::StockBajo, self::ComprobantePorValidar => 'aviso',
            default => 'info',
        };
    }
}
