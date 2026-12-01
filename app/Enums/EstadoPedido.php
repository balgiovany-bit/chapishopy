<?php

namespace App\Enums;

/**
 * Estados del pedido y la tabla de transiciones posibles. Un cambio de
 * estado que no esté aquí se rechaza: sin esta tabla, un clic mal puesto
 * devuelve un pedido ENTREGADO a PENDIENTE.
 *
 * La tabla es el máximo; TransicionesPedido la recorta según el pedido:
 * PENDIENTE → EN_PREPARACION solo con contra entrega, EN_RUTA solo para
 * envíos y LISTO_RETIRO solo para retiro en tienda.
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
    case ListoRetiro = 'LISTO_RETIRO';
    case NoEntregado = 'NO_ENTREGADO';

    /** @return list<self> */
    public function siguientes(): array
    {
        return match ($this) {
            // Contra entrega se prepara sin cobrar: se cobra al entregar.
            self::Pendiente => [self::Pagado, self::EnPreparacion, self::Revision, self::Cancelado],
            self::Pagado => [self::EnPreparacion, self::Cancelado],
            self::EnPreparacion => [self::EnRuta, self::ListoRetiro, self::Cancelado],
            // En camino no se cancela: el paquete está fuera. Si no se pudo entregar, se marca así.
            self::EnRuta => [self::Entregado, self::NoEntregado],
            // El paquete volvió: se vuelve a enviar o se cancela (y el stock vuelve).
            self::NoEntregado => [self::EnRuta, self::Cancelado],
            // Nadie lo recogió: se cancela y el stock vuelve.
            self::ListoRetiro => [self::Entregado, self::Cancelado],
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
        // Con contra entrega, preparación, ruta y retiro aún no están cobrados: lo distingue Pedido::scopeCobrados.
        return in_array($this, [self::Pagado, self::EnPreparacion, self::EnRuta, self::ListoRetiro, self::NoEntregado, self::Entregado, self::Devuelto], true);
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
            self::ListoRetiro => 'Listo para recoger',
            self::NoEntregado => 'No se pudo entregar',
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
            self::ListoRetiro => 'Marcar listo para recoger',
            self::NoEntregado => 'No se pudo entregar',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente, self::Revision, self::NoEntregado => 'aviso',
            self::Pagado, self::EnPreparacion, self::EnRuta, self::ListoRetiro => 'info',
            self::Entregado => 'exito',
            self::Cancelado, self::Devuelto => 'peligro',
        };
    }
}
