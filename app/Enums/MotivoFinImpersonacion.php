<?php

namespace App\Enums;

enum MotivoFinImpersonacion: string
{
    case FinalizadaPorAdministrador = 'FINALIZADA_POR_ADMINISTRADOR';
    case Caducada = 'CADUCADA';
    case SesionPlataformaCerrada = 'SESION_PLATAFORMA_CERRADA';
    case Invalida = 'INVALIDA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::FinalizadaPorAdministrador => 'Finalizada por el administrador',
            self::Caducada => 'Caducó',
            self::SesionPlataformaCerrada => 'Se cerró la sesión de plataforma',
            self::Invalida => 'Sesión inválida',
        };
    }
}
