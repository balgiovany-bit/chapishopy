<?php

namespace App\Servicios\Vitrina;

use App\Models\Tienda;
use App\Rules\TelefonoGuatemala;

/**
 * Enlace wa.me gratuito para escribirle a la tienda (diseño: la API de
 * WhatsApp exige cuenta verificada y cobra por mensaje). Solo si la tienda
 * tiene un teléfono de Guatemala válido; el texto va codificado en la URL.
 */
final class EnlaceWhatsApp
{
    public static function para(Tienda $tienda, string $texto): ?string
    {
        $telefono = TelefonoGuatemala::normalizar($tienda->telefono);

        if (! is_string($telefono) || preg_match('/^[2-7]\d{7}$/', $telefono) !== 1) {
            return null;
        }

        return 'https://wa.me/502'.$telefono.'?text='.rawurlencode($texto);
    }
}
