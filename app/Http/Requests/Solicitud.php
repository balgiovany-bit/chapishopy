<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base de los Form Requests del proyecto.
 *
 * Los middleware globales ya recortan espacios y convierten cadenas vacías en
 * null; aquí solo se agrega lo propio: correos y slugs en minúsculas. Nunca se
 * eliminan caracteres válidos "por si acaso".
 */
abstract class Solicitud extends FormRequest
{
    /** Campos que se pasan a minúsculas antes de validar. */
    protected array $camposEnMinusculas = [];

    public function authorize(): bool
    {
        // La autorización vive en las policies y en el middleware "can" de la ruta.
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalizados = [];

        foreach ($this->camposEnMinusculas as $campo) {
            $valor = $this->input($campo);

            if (is_string($valor)) {
                $normalizados[$campo] = mb_strtolower(trim($valor));
            }
        }

        if ($normalizados !== []) {
            $this->merge($normalizados);
        }
    }
}
