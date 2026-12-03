<?php

namespace App\Enums;

/** Por qué terminó una sesión del historial (sesiones_acceso). */
enum MotivoCierreSesion: string
{
    case Salida = 'salida';
    case CerradaADistancia = 'cerrada_a_distancia';
    case CambioContrasena = 'cambio_contrasena';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Salida => 'Cerró sesión',
            self::CerradaADistancia => 'Cerrada desde otro dispositivo',
            self::CambioContrasena => 'Cerrada al cambiar la contraseña',
        };
    }
}
