<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Teléfono de Guatemala según el plan de numeración: 8 dígitos que empiezan
 * en 2 o 6–7 (fijos) o en 3–5 (celulares). Se guarda sin código de país ni
 * separadores. No hay API pública gratuita que confirme que una línea existe;
 * esta regla descarta lo que no puede ser un número guatemalteco.
 */
class TelefonoGuatemala implements ValidationRule
{
    /** "+502 5555-1234", "(502) 5555 1234", "00502 55551234" → "55551234". */
    public static function normalizar(mixed $valor): mixed
    {
        if (! is_string($valor)) {
            return $valor;
        }

        $digitos = preg_replace('/[\s\-().]/', '', $valor) ?? '';
        $digitos = preg_replace('/^(\+|00)?502(?=\d{8}$)/', '', $digitos) ?? $digitos;

        return $digitos === '' ? null : $digitos;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[2-7]\d{7}$/', $value) !== 1) {
            $fail(':Attribute debe ser un número de Guatemala de 8 dígitos, por ejemplo 5555 1234.');
        }
    }
}
