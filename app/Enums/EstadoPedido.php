<?php

namespace App\Enums;

/**
 * Estados del pedido y la tabla de transiciones permitidas. Un cambio de
 * estado que no esté aquí se rechaza: sin esta tabla, un clic mal puesto
 * devuelve un pedido ENTREGADO a PENDIENTE.
 */
enum EstadoPedido: string
{
    case Pendiente = 'PENDIENTE';
    case Pagado = 'PAGADO';
    case EnPreparacion = 'EN_PREPARACION';
    case EnRuta = 'EN_RUTA';
    case Entregado = 'ENTREGADO';
    case Cancelado = 'CANCELADO';
    case Revision = 'REVISION';
    case Devuelto = 'DEVUELTO';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            self::Pendiente => [self::Pagado, self::Revision, self::Cancelado],
            self::Pagado => [self::EnPreparacion, self::Cancelado],
            self::EnPreparacion => [self::EnRuta, self::Cancelado],
            self::EnRuta => [self::Entregado],
            // DEVUELTO no se elige a mano: lo pone ServicioDevoluciones al aprobar la última devolución.
            self::Entregado => [],
            self::Revision => [self::Pagado, self::Cancelado],
            self::Cancelado, self::Devuelto => [],
        };
    }

    public function puedePasarA(self $nuevo): bool
    {
        return in_array($nuevo, $this->siguientes(), true);
    }

    /** El pedido ya se cobró: es lo que habilita su factura. */
    public function fuePagado(): bool
    {
        return in_array($this, [self::Pagado, self::EnPreparacion, self::EnRuta, self::Entregado, self::Devuelto], true);
    }

    public function retieneStock(): bool
    {
        return ! in_array($this, [self::Cancelado, self::Devuelto], true);
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente de pago',
            self::Pagado => 'Pagado',
            self::EnPreparacion => 'En preparación',
            self::EnRuta => 'En camino',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
            self::Revision => 'En revisión',
            self::Devuelto => 'Devuelto',
        };
    }

    /** Verbo para el botón que lleva a este estado. */
    public function accion(): string
    {
        return match ($this) {
            self::Pagado => 'Marcar como pagado',
            self::EnPreparacion => 'Pasar a preparación',
            self::EnRuta => 'Marcar en camino',
            self::Entregado => 'Marcar entregado',
            self::Cancelado => 'Cancelar pedido',
            self::Revision => 'Enviar a revisión',
            self::Devuelto => 'Registrar devolución total',
            self::Pendiente => 'Volver a pendiente',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente, self::Revision => 'aviso',
            self::Pagado, self::EnPreparacion, self::EnRuta => 'info',
            self::Entregado => 'exito',
            self::Cancelado, self::Devuelto => 'peligro',
        };
    }
}
