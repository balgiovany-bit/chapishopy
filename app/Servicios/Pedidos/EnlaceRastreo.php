<?php

namespace App\Servicios\Pedidos;

/**
 * Enlace de rastreo de una guía. La plantilla sale de la configuración
 * (plataforma.transportistas), nunca de lo que escribió la tienda, y la guía
 * va codificada: el número no puede cambiar el destino del enlace.
 */
final class EnlaceRastreo
{
    public static function para(?string $courier, ?string $guia): ?string
    {
        $plantilla = $courier === null ? null : (config('plataforma.transportistas', [])[$courier] ?? null);

        if (! is_string($plantilla) || ! str_starts_with($plantilla, 'https://') || blank($guia)) {
            return null;
        }

        return str_replace('{guia}', rawurlencode($guia), $plantilla);
    }
}
