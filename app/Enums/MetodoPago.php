<?php

namespace App\Enums;

/** La aplicación nunca recibe números de tarjeta: con tarjeta, el comprador paga en la página de la pasarela. */
enum MetodoPago: string
{
    case Tarjeta = 'tarjeta';
    case Transferencia = 'transferencia';
    case ContraEntrega = 'contra_entrega';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Tarjeta => 'Tarjeta de crédito o débito',
            self::Transferencia => 'Transferencia o depósito bancario',
            self::ContraEntrega => 'Pago contra entrega',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Tarjeta => 'Paga en la página segura de la pasarela. Sus datos de tarjeta nunca pasan por esta tienda.',
            self::Transferencia => 'Le mostramos la cuenta y sube la foto de su comprobante.',
            self::ContraEntrega => 'Paga al recibir su pedido o al recogerlo.',
        };
    }
}
