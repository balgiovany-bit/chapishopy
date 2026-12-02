<?php

namespace App\Enums;

/**
 * Un apartado nace activo (las unidades quedan reservadas) y termina una sola
 * vez: entregado en la tienda, cancelado o vencido. Al cancelarse o vencer, el
 * stock vuelve; al entregarse, ya salió.
 */
enum EstadoApartado: string
{
    case Activo = 'activo';
    case Entregado = 'entregado';
    case Cancelado = 'cancelado';
    case Vencido = 'vencido';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Apartado',
            self::Entregado => 'Entregado',
            self::Cancelado => 'Cancelado',
            self::Vencido => 'Vencido',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Activo => 'aviso',
            self::Entregado => 'exito',
            self::Cancelado, self::Vencido => 'neutro',
        };
    }
}
