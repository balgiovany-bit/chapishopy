<?php

namespace App\Enums;

/** Estado de una solicitud de soporte o queja. */
enum EstadoSolicitud: string
{
    case Abierta = 'abierta';
    case EnProceso = 'en_proceso';
    case EsperandoRespuesta = 'esperando_respuesta';
    case Resuelta = 'resuelta';
    case Cerrada = 'cerrada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Abierta => 'Abierta',
            self::EnProceso => 'En proceso',
            self::EsperandoRespuesta => 'Esperando respuesta',
            self::Resuelta => 'Resuelta',
            self::Cerrada => 'Cerrada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Abierta => 'aviso',
            self::EnProceso => 'info',
            self::EsperandoRespuesta => 'neutro',
            self::Resuelta => 'exito',
            self::Cerrada => 'neutro',
        };
    }

    /** Las que todavía piden atención del equipo o de la tienda. */
    public function pendiente(): bool
    {
        return in_array($this, [self::Abierta, self::EnProceso], true);
    }
}
