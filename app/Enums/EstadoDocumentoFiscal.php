<?php

namespace App\Enums;

enum EstadoDocumentoFiscal: string
{
    case Pendiente = 'pendiente';
    case Certificado = 'certificado';
    case Anulado = 'anulado';
    case Error = 'error';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'En proceso',
            self::Certificado => 'Certificado',
            self::Anulado => 'Anulado',
            self::Error => 'Con error',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'aviso',
            self::Certificado => 'exito',
            self::Anulado, self::Error => 'peligro',
        };
    }
}
