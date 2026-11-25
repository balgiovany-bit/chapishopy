<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Monto en quetzales para DECIMAL(12,2): hasta diez enteros y dos decimales,
 * mayor que cero (o mayor o igual, si se permite cero: un envío sin costo).
 * Se compara con bcmath, nunca con float.
 */
class Monto implements ValidationRule
{
    public function __construct(private readonly bool $permitirCero = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail(':Attribute debe ser un monto.');

            return;
        }

        $texto = (string) $value;

        if (! preg_match('/^\d{1,10}(\.\d{1,2})?$/', $texto)) {
            $fail(':Attribute debe ser un monto con hasta dos decimales, por ejemplo 125.50.');

            return;
        }

        if ($this->permitirCero ? bccomp($texto, '0', 2) < 0 : bccomp($texto, '0', 2) <= 0) {
            $fail($this->permitirCero ? ':Attribute no puede ser negativo.' : ':Attribute debe ser mayor que cero.');
        }
    }
}
