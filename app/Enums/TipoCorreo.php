<?php

namespace App\Enums;

/** Los correos que la plataforma envía en nombre de una tienda. */
enum TipoCorreo: string
{
    case PedidoRecibido = 'pedido_recibido';
    case PedidoEnRuta = 'pedido_en_ruta';
    case PedidoListoRetiro = 'pedido_listo_retiro';
    case PedidoNoEntregado = 'pedido_no_entregado';
    case PedidoEntregado = 'pedido_entregado';
    case PedidoCancelado = 'pedido_cancelado';
    case ComprobanteRechazado = 'comprobante_rechazado';
    case DocumentoFiscal = 'documento_fiscal';
    case AvisoNuevoPedido = 'aviso_nuevo_pedido';
    case AvisoPagoTardio = 'aviso_pago_tardio';
    case RecordatorioCarrito = 'recordatorio_carrito';
    case CuentaVerificar = 'cuenta_verificar';
    case CuentaReclamar = 'cuenta_reclamar';
    case CuentaRecuperar = 'cuenta_recuperar';
    case AvisoSuscripcion = 'aviso_suscripcion';
    case ContrasenaRestablecida = 'contrasena_restablecida';
    case QuejaRecibida = 'queja_recibida';
    case QuejaRespondida = 'queja_respondida';
    case ResumenStockBajo = 'resumen_stock_bajo';
    case ProductoDisponible = 'producto_disponible';
}
