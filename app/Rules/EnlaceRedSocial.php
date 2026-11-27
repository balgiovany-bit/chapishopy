<?php

namespace App\Rules;

use App\Servicios\Vitrina\PersonalizacionVitrina;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Enlace a una red social: https y el sitio exacto de esa red. Así un enlace
 * del pie nunca lleva a javascript:, a data: ni a un dominio que solo se
 * parezca al de la red.
 */
class EnlaceRedSocial implements ValidationRule
{
    public function __construct(private readonly string $red) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PersonalizacionVitrina::enlaceDeRedValido($this->red, $value)) {
            $nombre = PersonalizacionVitrina::REDES[$this->red][0] ?? 'la red';
            $sitio = PersonalizacionVitrina::REDES[$this->red][1][0] ?? '';
            $fail("Pegue el enlace completo de su perfil de {$nombre}, por ejemplo https://{$sitio}/su-tienda.");
        }
    }
}
